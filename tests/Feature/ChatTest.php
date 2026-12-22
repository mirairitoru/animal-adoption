<?php

/*
|--------------------------------------------------------------------------
| チャットのテスト（ユーザー側・保護団体側）
|--------------------------------------------------------------------------
| User\ChatController と Org\ChatController を確かめます。
|
| ■ 既読の仕組み
|   メッセージを「開いた」ときに、message_reads テーブルに
|   「誰が（reader_type / reader_id）どのメッセージ（message_id）を読んだか」が保存されます。
|   ・ユーザーがチャットを開く → 団体からのメッセージが既読になる
|   ・団体がチャットを開く     → ユーザーからのメッセージが既読になる
*/

use App\Models\Message;
use App\Models\Organization;
use App\Models\User;


// ===== ユーザー側 =====

test('ユーザーはチャットを送信できる', function () {
    [$org, $animal, $user, $match, $chat] = createMatchWithChat();

    $this->actingAs($user, 'web')
        ->post(route('user.chat.store', $match), ['message' => 'はじめまして'])
        ->assertRedirect(route('user.chat.show', $match));

    $this->assertDatabaseHas('messages', [
        'chat_id' => $chat->id,
        'sender_type' => 'user',
        'sender_id' => $user->id,
        'message' => 'はじめまして',
    ]);
});

test('空のメッセージは送信できない', function (string $guard, string $routeName) {
    [$org, $animal, $user, $match] = createMatchWithChat();
    // $guard が 'web' ならユーザー、'org' なら団体でログイン
    $actor = $guard === 'web' ? $user : $org;

    $this->actingAs($actor, $guard)
        ->post(route($routeName, $match), ['message' => ''])
        ->assertSessionHasErrors('message');

    expect(Message::count())->toBe(0);
})->with([
    'ユーザー' => ['web', 'user.chat.store'],
    '保護団体' => ['org', 'org.chat.store'],
]);

test('ユーザーがチャットを開くと、団体からのメッセージが既読になる', function () {
    [$org, $animal, $user, $match, $chat] = createMatchWithChat();
    $fromOrg = $chat->messages()->create(['sender_type' => 'organization', 'sender_id' => $org->id, 'message' => '団体から']);
    $fromUser = $chat->messages()->create(['sender_type' => 'user', 'sender_id' => $user->id, 'message' => '自分から']);

    $this->actingAs($user, 'web')
        ->get(route('user.chat.show', $match))
        ->assertOk()
        ->assertSee('団体から')
        ->assertSee('自分から');

    // 団体からのメッセージだけ「ユーザーが既読」になる
    expect($fromOrg->reads()->where('reader_type', 'user')->where('reader_id', $user->id)->exists())->toBeTrue();
    expect($fromUser->reads()->exists())->toBeFalse();
});

test('ユーザーのチャット一覧に、未読件数が表示される', function () {
    [$org, $animal, $user, $match, $chat] = createMatchWithChat();
    $chat->messages()->create(['sender_type' => 'organization', 'sender_id' => $org->id, 'message' => '1通目']);
    $chat->messages()->create(['sender_type' => 'organization', 'sender_id' => $org->id, 'message' => '2通目']);

    $matches = $this->actingAs($user, 'web')
        ->get(route('user.chat.index'))
        ->assertOk()
        ->viewData('matches');

    expect($matches->first()->unread_count)->toBe(2);
});

test('ユーザーがチャットを開いている間も、横の一覧に他のチャットの未読件数が表示される', function () {
    // 同じユーザーが2つのマッチを持っている状態
    [, , $user, $openedMatch] = createMatchWithChat();
    [$otherOrg, , , $otherMatch, $otherChat] = createMatchWithChat();
    $otherMatch->update(['user_id' => $user->id]);
    $otherChat->messages()->create(['sender_type' => 'organization', 'sender_id' => $otherOrg->id, 'message' => '未読です']);

    // 1つ目のチャットを開く
    $matches = $this->actingAs($user, 'web')
        ->get(route('user.chat.show', $openedMatch))
        ->viewData('matches');

    // 2つ目のチャットの未読(1件)が一覧に出ているはず
    expect($matches->firstWhere('id', $otherMatch->id)->unread_count)->toBe(1);
});

test('ユーザーのチャット一覧は、動物名・団体名で検索できる', function () {
    [, , $user] = createMatchWithChat(['animal_name' => 'ケンサクタイショウ']);
    // 同じユーザーで、別の動物とのマッチも作る
    [, $otherAnimal, , $otherMatch] = createMatchWithChat(['animal_name' => 'ベツノコ']);
    $otherMatch->update(['user_id' => $user->id]);

    $matches = $this->actingAs($user, 'web')
        ->get(route('user.chat.index', ['q' => 'ケンサク']))
        ->viewData('matches');

    expect($matches->pluck('animal.animal_name')->all())->toBe(['ケンサクタイショウ']);
});

test('ユーザーは他の人のチャットを見たり送信したりできない', function () {
    [, , , $match] = createMatchWithChat();
    $stranger = User::factory()->create();

    $this->actingAs($stranger, 'web')->get(route('user.chat.show', $match))->assertForbidden();
    $this->actingAs($stranger, 'web')->post(route('user.chat.store', $match), ['message' => 'こんにちは'])->assertForbidden();

    expect(Message::count())->toBe(0);
});

// ===== 保護団体側 =====

test('団体はチャットを送信できる', function () {
    [$org, $animal, $user, $match, $chat] = createMatchWithChat();

    $this->actingAs($org, 'org')
        ->post(route('org.chat.store', $match), ['message' => 'ご連絡ありがとうございます'])
        ->assertRedirect(route('org.chat.show', $match));

    $this->assertDatabaseHas('messages', [
        'chat_id' => $chat->id,
        'sender_type' => 'organization',
        'sender_id' => $org->id,
    ]);
});

test('団体がチャットを開くと、ユーザーからのメッセージが既読になる', function () {
    [$org, $animal, $user, $match, $chat] = createMatchWithChat();
    $fromUser = $chat->messages()->create(['sender_type' => 'user', 'sender_id' => $user->id, 'message' => 'ユーザーから']);

    $this->actingAs($org, 'org')
        ->get(route('org.chat.show', $match))
        ->assertOk()
        ->assertSee('ユーザーから');

    expect($fromUser->reads()->where('reader_type', 'organization')->where('reader_id', $org->id)->exists())->toBeTrue();
});

test('団体のチャット一覧に、未読件数が表示される', function () {
    [$org, $animal, $user, $match, $chat] = createMatchWithChat();
    $chat->messages()->create(['sender_type' => 'user', 'sender_id' => $user->id, 'message' => '未読です']);

    $matches = $this->actingAs($org, 'org')
        ->get(route('org.chat.index'))
        ->assertOk()
        ->viewData('matches');

    expect($matches->first()->unread_count)->toBe(1);
});

test('団体のチャット一覧には、自分の動物のマッチだけが表示される', function () {
    [$org, $myAnimal] = createMatchWithChat();
    createMatchWithChat(); // 別の団体のマッチ

    $matches = $this->actingAs($org, 'org')->get(route('org.chat.index'))->viewData('matches');

    expect($matches)->toHaveCount(1);
    expect($matches->first()->animal_id)->toBe($myAnimal->id);
});

test('団体は他の団体のチャットを見たり送信したりできない', function () {
    [, , , $match] = createMatchWithChat();
    $otherOrg = Organization::factory()->create();

    $this->actingAs($otherOrg, 'org')->get(route('org.chat.show', $match))->assertForbidden();
    $this->actingAs($otherOrg, 'org')->post(route('org.chat.store', $match), ['message' => 'こんにちは'])->assertForbidden();

    expect(Message::count())->toBe(0);
});

test('開いたチャットの未読件数は、その画面の一覧でも0になる', function (string $guard, string $routeName, string $senderType) {
    [$org, , $user, $match, $chat] = createMatchWithChat();
    $actor = $guard === 'web' ? $user : $org;
    $sender = $guard === 'web' ? $org : $user;
    $chat->messages()->create(['sender_type' => $senderType, 'sender_id' => $sender->id, 'message' => '未読です']);

    $matches = $this->actingAs($actor, $guard)
        ->get(route($routeName, $match))
        ->assertOk()
        ->viewData('matches');

    expect($matches->first()->unread_count)->toBe(0);
})->with([
    'ユーザー' => ['web', 'user.chat.show', 'organization'],
    '保護団体' => ['org', 'org.chat.show', 'user'],
]);

test('チャットがないマッチでも画面を開け、送信するとチャットが作られる', function (string $guard, string $prefix) {
    [$org, , $user, $match, $chat] = createMatchWithChat();
    $chat->delete();
    $actor = $guard === 'web' ? $user : $org;

    $this->actingAs($actor, $guard)->get(route("{$prefix}.chat.index"))->assertOk();
    $this->actingAs($actor, $guard)->get(route("{$prefix}.chat.show", $match))->assertOk();
    $this->actingAs($actor, $guard)
        ->post(route("{$prefix}.chat.store", $match), ['message' => 'こんにちは'])
        ->assertRedirect(route("{$prefix}.chat.show", $match));

    expect($match->chat()->count())->toBe(1);
    expect($match->chat()->first()->messages()->count())->toBe(1);
})->with([
    'ユーザー' => ['web', 'user'],
    '保護団体' => ['org', 'org'],
]);

test('団体のチャット一覧は動物名・ニックネームで検索でき、他の団体のマッチは出ない', function (string $keyword) {
    [$org, $animal, $user, $match] = createMatchWithChat(['animal_name' => 'ケンサク犬']);
    $user->update(['nickname' => 'たろう']);

    // 同じ団体の、検索に当てはまらないマッチ
    $otherAnimal = \App\Models\Animal::factory()->create(['organization_id' => $org->id, 'animal_name' => '別の猫']);
    $otherUser = \App\Models\User::factory()->create(['user_name' => '山田', 'nickname' => 'はなこ']);
    \App\Models\AdoptionMatch::create(['user_id' => $otherUser->id, 'animal_id' => $otherAnimal->id, 'status' => '譲渡準備中']);

    // 他の団体の、同じ名前の動物
    createMatchWithChat(['animal_name' => 'ケンサク犬']);

    $response = $this->actingAs($org, 'org')->get(route('org.chat.index', ['q' => $keyword]))->assertOk();

    expect($response->viewData('matches')->pluck('id')->all())->toBe([$match->id]);
})->with(['ケンサク', 'たろう']);

test('チャットは9999文字まで送れて、10000文字は送れない', function () {
    [$org, $animal, $user, $match, $chat] = createMatchWithChat();

    $this->actingAs($user, 'web')
        ->post(route('user.chat.store', $match), ['message' => str_repeat('あ', 10000)])
        ->assertSessionHasErrors('message');
    $this->actingAs($org, 'org')
        ->post(route('org.chat.store', $match), ['message' => str_repeat('あ', 10000)])
        ->assertSessionHasErrors('message');
    expect($chat->messages()->count())->toBe(0);

    $this->actingAs($user, 'web')
        ->post(route('user.chat.store', $match), ['message' => str_repeat('あ', 9999)])
        ->assertSessionHasNoErrors();
    expect($chat->messages()->count())->toBe(1);
});

test('メッセージに配列を送っても、エラー画面にならない', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();

    $this->actingAs($user, 'web')
        ->post(route('user.chat.store', $match), ['message' => ['a']])
        ->assertSessionHasErrors('message');
    $this->actingAs($org, 'org')
        ->post(route('org.chat.store', $match), ['message' => ['a']])
        ->assertSessionHasErrors('message');
});

test('チャットに書かれたHTMLは、実行されず文字として表示される', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();
    $script = '<script>alert(1)</script>';
    $this->actingAs($user, 'web')->post(route('user.chat.store', $match), ['message' => $script]);

    $this->actingAs($org, 'org')
        ->get(route('org.chat.show', $match))
        ->assertDontSee($script, false)
        ->assertSee($script);
});