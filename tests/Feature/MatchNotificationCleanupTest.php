<?php

/*
|--------------------------------------------------------------------------
| マッチのキャンセル・譲渡完了時のお知らせの整理
|--------------------------------------------------------------------------
| ・キャンセルされたマッチのお知らせが残らない（残ると 404 になる）
| ・団体のお知らせは、同じユーザー×同じ動物で「興味あり」「マッチ成立」「譲渡完了」の最新1件にまとまる
*/

use App\Models\Favorite;
use App\Models\User;
use App\Notifications\CompleteNotification;
use App\Notifications\FavoriteNotification;
use App\Notifications\MatchNotification;
use App\Notifications\UserChatMessageNotification;
use App\Notifications\UserCompleteNotification;
use App\Notifications\UserFavoriteClosedNotification;
use App\Notifications\UserMatchNotification;

test('ユーザーがマッチをキャンセルすると、団体・ユーザー双方のマッチ関連のお知らせが削除される', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();

    $org->notify(new FavoriteNotification($user, $animal));
    $org->notify(new MatchNotification($user, $animal));
    $user->notify(new UserMatchNotification($match));
    $user->notify(new UserChatMessageNotification($match, 'こんにちは'));

    $this->actingAs($user, 'web')->delete(route('matches.destroy', $match));

    expect($org->notifications()->count())->toBe(0);
    expect($user->notifications()->count())->toBe(0);
});

test('マッチのキャンセルで、他のマッチのお知らせは削除されない', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();
    [$org2, $animal2, $user2, $match2] = createMatchWithChat();

    $user2->notify(new UserMatchNotification($match2));
    $org2->notify(new MatchNotification($user2, $animal2));

    $this->actingAs($user, 'web')->delete(route('matches.destroy', $match));

    expect($user2->notifications()->count())->toBe(1);
    expect($org2->notifications()->count())->toBe(1);
});

test('マッチのキャンセルで募集が再開されると、他のユーザーの「募集終了」のお知らせが削除される', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();
    $other = Favorite::factory()->closed()->create(['animal_id' => $animal->id]);
    $other->user->notify(new UserFavoriteClosedNotification($animal));

    $this->actingAs($user, 'web')->delete(route('matches.destroy', $match));

    expect($other->user->notifications()->count())->toBe(0);
});

test('興味ありをキャンセルすると、団体への「興味あり」のお知らせが削除される', function () {
    [$org, $animal] = createMatchWithChat(['adoption_status' => '募集中']);
    $user = User::factory()->create();
    $favorite = Favorite::create(['user_id' => $user->id, 'animal_id' => $animal->id, 'status' => 'pending']);
    $org->notify(new FavoriteNotification($user, $animal));

    $this->actingAs($user, 'web')->delete(route('favorites.destroy', $favorite->id));

    expect($org->notifications()->where('type', FavoriteNotification::class)->count())->toBe(0);
});

test('譲渡完了にすると、マッチ成立のお知らせが譲渡完了の1件にまとまる（二重に完了しても1件）', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();
    $org->notify(new MatchNotification($user, $animal));
    $user->notify(new UserMatchNotification($match));

    $this->actingAs($org, 'org')->patch(route('org.match.status.update', $match), ['status' => '譲渡完了']);
    $this->actingAs($org, 'org')->patch(route('org.match.status.update', $match), ['status' => '譲渡完了']);

    expect($org->notifications()->pluck('type')->all())->toBe([CompleteNotification::class]);
    expect($user->notifications()->pluck('type')->all())->toBe([UserCompleteNotification::class]);
});

test('リンク先のマッチが消えたお知らせを開いても 404 にならず、お知らせが削除される', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();
    $user->notify(new UserMatchNotification($match));
    $notification = $user->notifications()->first();
    $match->chat()->delete();
    $match->delete();

    $this->actingAs($user, 'web')
        ->from(route('user.mypage'))
        ->get(route('notifications.show', $notification->id))
        ->assertRedirect(route('user.mypage'))
        ->assertSessionHas('error');

    expect($user->notifications()->count())->toBe(0);
});

test('団体のお知らせは、興味あり → マッチ成立 → 譲渡完了 と進むたびに1件に置き換わる', function () {
    $org = \App\Models\Organization::factory()->create();
    $animal = \App\Models\Animal::factory()->create(['organization_id' => $org->id, 'adoption_status' => '募集中']);
    $user = User::factory()->create();
    $other = User::factory()->create();

    // 興味あり（別のユーザーの興味ありは、別の1件として残る）
    $this->actingAs($user, 'web')->post(route('favorites.store', $animal));
    $this->actingAs($other, 'web')->post(route('favorites.store', $animal));
    $userTypes = fn () => $org->notifications()->get()
        ->filter(fn ($n) => (int) $n->data['user_id'] === $user->id)->pluck('type')->values()->all();
    expect($userTypes())->toBe([FavoriteNotification::class]);

    // マッチ成立：興味ありの通知がマッチ成立に置き換わる
    $favorite = Favorite::where('user_id', $user->id)->where('animal_id', $animal->id)->first();
    $this->actingAs($org, 'org')->post(route('org.match.approve', $favorite));
    expect($userTypes())->toBe([MatchNotification::class]);

    // 譲渡完了：マッチ成立の通知が譲渡完了に置き換わる
    $match = \App\Models\AdoptionMatch::where('user_id', $user->id)->where('animal_id', $animal->id)->first();
    $this->actingAs($org, 'org')->patch(route('org.match.status.update', $match), ['status' => '譲渡完了']);
    expect($userTypes())->toBe([CompleteNotification::class]);

    // 別のユーザーの興味ありの通知はそのまま
    expect($org->notifications()->count())->toBe(2);
});

test('興味ありを取り消して再登録しても、団体の「興味あり」のお知らせは1件だけ', function () {
    $org = \App\Models\Organization::factory()->create();
    $animal = \App\Models\Animal::factory()->create(['organization_id' => $org->id, 'adoption_status' => '募集中']);
    $user = User::factory()->create();

    $this->actingAs($user, 'web')->post(route('favorites.store', $animal));
    $favorite = Favorite::where('user_id', $user->id)->first();
    $this->actingAs($user, 'web')->delete(route('favorites.destroy', $favorite->id));
    $this->actingAs($user, 'web')->post(route('favorites.store', $animal));

    expect($org->notifications()->pluck('type')->all())->toBe([FavoriteNotification::class]);
});
