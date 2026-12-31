<?php

namespace Database\Seeders;

use App\Models\AdoptionMatch;
use App\Models\Animal;
use App\Models\Bookmark;
use App\Models\Chat;
use App\Models\Favorite;
use App\Models\Message;
use App\Models\MessageRead;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\CompleteNotification;
use App\Notifications\FavoriteNotification;
use App\Notifications\MatchNotification;
use App\Notifications\UserChatMessageNotification;
use App\Notifications\UserCompleteNotification;
use App\Notifications\UserFavoriteClosedNotification;
use App\Notifications\UserMatchNotification;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user1 = User::factory()->create([
            'email' => 'test-user1@example.com',
            'password' => Hash::make('password1'),
        ]);
        $user2 = User::factory()->create([
            'email' => 'test-user2@example.com',
            'password' => Hash::make('password2'),
        ]);
        $user = User::factory()->create([
            'email' => 'test-user3@example.com',
            'password' => Hash::make('password3'),
        ]);

        Organization::factory()->create([
            'email' => 'test-org1@example.com',
            'password' => Hash::make('password4'),
        ]);
        Organization::factory()->create([
            'email' => 'test-org2@example.com',
            'password' => Hash::make('password5'),
        ]);
        $organization = Organization::factory()->create([
            'email' => 'test-org3@example.com',
            'password' => Hash::make('password6'),
        ]);

        // 募集中の動物 12匹（そのうち 3匹にユーザー3が「興味あり」）
        $pendingAnimals = Animal::factory()->count(12)->create([
            'organization_id' => $organization->id,
            'adoption_status' => '募集中',
        ]);

        foreach ($pendingAnimals->take(3) as $animal) {
            Favorite::factory()->create([
                'user_id' => $user->id,
                'animal_id' => $animal->id,
                'status' => 'pending',
            ]);

            // 団体へのお知らせ：興味あり
            $this->notify($organization, new FavoriteNotification($user, $animal));
        }

        // マッチ中の動物 3匹（承認したときと同じく、1匹ごとに 興味あり → マッチ → チャット を作る）
        $matchedAnimals = Animal::factory()->count(3)->create([
            'organization_id' => $organization->id,
            'adoption_status' => 'マッチ中',
        ]);

        foreach ($matchedAnimals as $animal) {
            Favorite::factory()->matched()->create([
                'user_id' => $user->id,
                'animal_id' => $animal->id,
            ]);

            $match = AdoptionMatch::factory()->preparing()->create([
                'user_id' => $user->id,
                'animal_id' => $animal->id,
            ]);

            $chat = Chat::factory()->create([
                'match_id' => $match->id,
                'status' => 'active',
            ]);

            // ユーザー → 団体 の順にやり取りし、どちらも相手のメッセージを既読にしておく
            $userMessage = Message::factory()->fromUser($user->id)->create([
                'chat_id' => $chat->id,
            ]);

            $organizationMessage = Message::factory()->fromOrganization($organization->id)->create([
                'chat_id' => $chat->id,
            ]);

            MessageRead::factory()->byOrganization($organization->id)->create([
                'message_id' => $userMessage->id,
            ]);

            MessageRead::factory()->byUser($user->id)->create([
                'message_id' => $organizationMessage->id,
            ]);

            // お知らせ：団体へ「マッチ成立」、ユーザーへ「マッチ成立」「チャットメッセージ」
            // （団体のお知らせはユーザー×動物ごとに最新の1件なので、興味ありの通知は作らない）
            $this->notify($organization, new MatchNotification($user, $animal));
            $this->notify($user, new UserMatchNotification($match));
            $this->notify($user, new UserChatMessageNotification($match, $organizationMessage->message));
        }

        // ユーザー2：マッチ中の1匹目に興味ありを送っていたが、ユーザー3とのマッチ成立で募集終了
        $closedAnimal = $matchedAnimals->first();
        Favorite::factory()->closed()->create([
            'user_id' => $user2->id,
            'animal_id' => $closedAnimal->id,
        ]);
        $this->notify($user2, new UserFavoriteClosedNotification($closedAnimal));

        // 譲渡完了の動物 1匹（興味あり → マッチ → 譲渡完了まで進んだもの）
        $adoptedAnimal = Animal::factory()->create([
            'organization_id' => $organization->id,
            'adoption_status' => '譲渡完了',
        ]);
        Favorite::factory()->matched()->create([
            'user_id' => $user->id,
            'animal_id' => $adoptedAnimal->id,
        ]);
        $adoptedMatch = AdoptionMatch::factory()->completed()->create([
            'user_id' => $user->id,
            'animal_id' => $adoptedAnimal->id,
        ]);
        Chat::factory()->create([
            'match_id' => $adoptedMatch->id,
            'status' => 'active',
        ]);
        $this->notify($organization, new CompleteNotification($user, $adoptedAnimal, $adoptedMatch));
        $this->notify($user, new UserCompleteNotification($adoptedMatch));

        // 既読と未読が混ざるように、古い方から半分ほど既読にする
        foreach ([$organization, $user] as $notifiable) {
            $notifiable->notifications()->reorder('created_at')->take(3)->get()->markAsRead();
        }

        // お気に入り（興味ありとは別）：ユーザー3は募集中の4匹、ユーザー1は2匹
        foreach ($pendingAnimals->slice(2, 4) as $animal) {
            Bookmark::create(['user_id' => $user->id, 'animal_id' => $animal->id]);
        }
        foreach ($pendingAnimals->slice(6, 2) as $animal) {
            Bookmark::create(['user_id' => $user1->id, 'animal_id' => $animal->id]);
        }
    }

    // お知らせを作る
    // 作成日時を少しずつずらして、一覧の並び順が実際の流れと同じになるようにする
    private int $notifiedCount = 0;

    private function notify(object $notifiable, object $notification): void
    {
        $this->notifiedCount++;

        Carbon::setTestNow(now()->subDays(3)->addMinutes($this->notifiedCount * 30));
        $notifiable->notify($notification);
        Carbon::setTestNow();
    }
}
