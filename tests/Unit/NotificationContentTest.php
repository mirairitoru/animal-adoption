<?php

/*
|--------------------------------------------------------------------------
| 【Unit テスト】通知の中身
|--------------------------------------------------------------------------
| app/Notifications/ の各通知が、データベースに保存する内容（toDatabase の戻り値）を確かめます。
|
| 通知の中身は「ヘッダーのお知らせ」や「通知一覧」にそのまま表示され、
| url は「通知を開いたときの移動先」になります。
| 文言や移動先を変えたときに、意図せず壊していないかをここで気付けます。
|
| 画面を通さず、通知クラスを直接 new して toDatabase() を呼ぶので Unit テストです。
*/

use App\Models\AdoptionMatch;
use App\Models\Animal;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\CompleteNotification;
use App\Notifications\FavoriteNotification;
use App\Notifications\MatchNotification;
use App\Notifications\UserChatMessageNotification;
use App\Notifications\UserCompleteNotification;
use App\Notifications\UserFavoriteClosedNotification;
use App\Notifications\UserMatchNotification;

beforeEach(function () {
    $this->org = Organization::factory()->create(['org_name' => 'わんにゃん会']);
    $this->animal = Animal::factory()->create(['organization_id' => $this->org->id, 'animal_name' => 'ポチ']);
    $this->user = User::factory()->create(['nickname' => 'たろう']);
    $this->match = AdoptionMatch::create([
        'user_id' => $this->user->id,
        'animal_id' => $this->animal->id,
        'status' => '譲渡準備中',
    ]);
});

// ===== 保護団体向け =====

test('興味あり通知（団体向け）は、その動物を選択した興味あり画面へ移動する', function () {
    $data = (new FavoriteNotification($this->user, $this->animal))->toDatabase($this->org);

    // toMatchArray … 指定したキーと値が含まれているか（他のキーがあってもOK）
    expect($data)->toMatchArray([
        'type' => 'favorite',
        'title' => '興味あり',
        'message' => 'たろうさんが「ポチ」に興味ありしました',
        'url' => route('org.favorite.index', ['animal_id' => $this->animal->id], absolute:false),
    ]);
});

test('マッチ成立通知（団体向け）は、その動物を選択したマッチ画面へ移動する', function () {
    $data = (new MatchNotification($this->user, $this->animal))->toDatabase($this->org);

    expect($data)->toMatchArray([
        'type' => 'match',
        'message' => 'たろうさんと「ポチ」のマッチが成立しました。',
        'url' => route('org.match.index', ['animal_id' => $this->animal->id], absolute:false),
    ]);
});

test('譲渡完了通知（団体向け）は、チャット画面へ移動する', function () {
    $data = (new CompleteNotification($this->user, $this->animal, $this->match))->toDatabase($this->org);

    expect($data)->toMatchArray([
        'type' => 'complete',
        'message' => '「ポチ」をたろうさんへ譲渡しました。',
        'match_id' => $this->match->id,
        'url' => route('org.chat.show', $this->match, absolute:false),
    ]);
});

// ===== ユーザー向け =====

test('マッチ成立通知（ユーザー向け）は、チャット画面へ移動する', function () {
    $data = (new UserMatchNotification($this->match))->toDatabase($this->user);

    expect($data)->toMatchArray([
        'type' => 'match',
        'message' => 'わんにゃん会が「ポチ」の興味ありを承認しました。チャットで相談を始めましょう。',
        'match_id' => $this->match->id,
        'url' => route('user.chat.show', $this->match, absolute:false),
    ]);
});

test('チャット通知（ユーザー向け）は、長いメッセージを省略する', function () {
    $longText = str_repeat('あ', 100);

    $data = (new UserChatMessageNotification($this->match, $longText))->toDatabase($this->user);

    // Str::limit($body, 60) は「文字数」ではなく「表示幅」で数えます。
    // 全角文字（日本語）は1文字で幅2なので、日本語だけなら 60 ÷ 2 = 30文字＋「...」になります。
    expect($data['message'])->toBe('わんにゃん会（ポチ）：' . str_repeat('あ', 30) . '...');
    expect($data['match_id'])->toBe($this->match->id);
    expect($data['url'])->toBe(route('user.chat.show', $this->match, absolute:false));
});

test('譲渡完了通知（ユーザー向け）は、チャット画面へ移動する', function () {
    $data = (new UserCompleteNotification($this->match))->toDatabase($this->user);

    expect($data)->toMatchArray([
        'type' => 'complete',
        'message' => '「ポチ」の譲渡が完了しました。新しい家族としてよろしくお願いします。',
        'url' => route('user.chat.show', $this->match, absolute:false),
    ]);
});

test('募集終了通知（ユーザー向け）は、動物一覧へ移動する', function () {
    $data = (new UserFavoriteClosedNotification($this->animal))->toDatabase($this->user);

    expect($data)->toMatchArray([
        'type' => 'closed',
        'message' => '「ポチ」は別の方とのマッチが成立したため、募集を終了しました。',
        'url' => route('animals',absolute:false),
    ]);
});

test('通知はすべてデータベースに保存する（メールでは送らない）', function () {
    $notifications = [
        new FavoriteNotification($this->user, $this->animal),
        new MatchNotification($this->user, $this->animal),
        new CompleteNotification($this->user, $this->animal, $this->match),
        new UserMatchNotification($this->match),
        new UserChatMessageNotification($this->match, 'こんにちは'),
        new UserCompleteNotification($this->match),
        new UserFavoriteClosedNotification($this->animal),
    ];

    foreach ($notifications as $notification) {
        // via() … 通知をどこに送るか（'database' = notifications テーブル）
        expect($notification->via($this->user))->toBe(['database']);
    }
});
