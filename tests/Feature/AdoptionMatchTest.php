<?php

/*
|--------------------------------------------------------------------------
| マッチ（承認・進行状況の変更・キャンセル）のテスト
|--------------------------------------------------------------------------
| AdoptionMatchController を確かめます。このアプリでいちばん大事な流れです。
|
|   ユーザーが「興味あり」を送る
|        ↓
|   保護団体が承認する（approve）       … マッチ成立・チャット作成・動物は「マッチ中」
|        ↓
|   団体が「譲渡完了」にする（updateStatus） … 動物は「譲渡完了」
|
|   ※ 途中でユーザーがマッチをキャンセルする（destroy）と、動物は「募集中」に戻る
|
| 1つの操作で複数のデータが変わるので、「何がどう変わるべきか」を1つずつ確認します。
| （通知が届くかは UserBookmarkAndNotificationTest.php で確認済み）
*/

use App\Models\AdoptionMatch;
use App\Models\Animal;
use App\Models\Chat;
use App\Models\Favorite;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Event;

// ===== 興味あり管理・マッチ管理の画面 =====

test('興味あり管理には、自分の動物で返事待ち(pending)があるものだけ表示される', function () {
    $org = Organization::factory()->create();
    $waiting = Animal::factory()->create(['organization_id' => $org->id, 'animal_name' => 'マチビト']);
    Animal::factory()->create(['organization_id' => $org->id, 'animal_name' => 'ダレモイナイ']);
    $others = Animal::factory()->create(['animal_name' => 'ヨソノコ']); // 他の団体の動物
    Favorite::factory()->create(['animal_id' => $waiting->id]);
    Favorite::factory()->create(['animal_id' => $others->id]);

    $animals = $this->actingAs($org, 'org')
        ->get(route('org.favorite.index'))
        ->assertOk()
        ->viewData('animals');

    // pluck('animal_name') … 一覧から名前だけを取り出す
    expect($animals->pluck('animal_name')->all())->toBe(['マチビト']);
});

test('興味あり管理で動物を選ぶと、興味ありを送ったユーザーが表示される', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id]);
    $user = User::factory()->create(['nickname' => 'きょうみさん']);
    Favorite::create(['user_id' => $user->id, 'animal_id' => $animal->id, 'status' => 'pending']);

    $this->actingAs($org, 'org')
        ->get(route('org.favorite.index', ['animal_id' => $animal->id]))
        ->assertOk()
        ->assertSee('きょうみさん');
});

test('興味あり管理で他の団体の動物IDを指定しても、その応募者は表示されない', function () {
    $org = Organization::factory()->create();
    // 自分の動物にも返事待ちがある（一覧画面そのものは開ける状態）
    $mine = Animal::factory()->create(['organization_id' => $org->id]);
    Favorite::factory()->create(['animal_id' => $mine->id]);

    $others = Animal::factory()->create(); // 他の団体の動物
    $applicant = User::factory()->create([
        'nickname' => 'ヨソノオウボシャ',
        'residence_area' => 'ヒミツノジュウショ',
    ]);
    Favorite::create(['user_id' => $applicant->id, 'animal_id' => $others->id, 'status' => 'pending']);

    $response = $this->actingAs($org, 'org')
        ->get(route('org.favorite.index', ['animal_id' => $others->id]))
        ->assertOk()
        ->assertDontSee('ヨソノオウボシャ')
        ->assertDontSee('ヒミツノジュウショ');

    expect($response->viewData('selectedAnimal'))->toBeNull();
    expect($response->viewData('favoritedUsers'))->toBeEmpty();
});

test('マッチ管理で動物を選ぶと、進行状況（タイムライン）が表示される', function () {
    [$org, $animal, $user, $match, $chat] = createMatchWithChat();
    $chat->messages()->create(['sender_type' => 'organization', 'sender_id' => $org->id, 'message' => 'こんにちは']);

    $response = $this->actingAs($org, 'org')
        ->get(route('org.match.index', ['animal_id' => $animal->id]))
        ->assertOk();

    expect(collect($response->viewData('timelines'))->pluck('text')->all())
        ->toContain('マッチが成立しました')
        ->toContain('保護団体がチャットを送信しました');
});

test('興味あり管理の2ページ目のリンクにも、選んだ動物のIDが引き継がれる', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id]);
    $favorites = Favorite::factory()->count(4)->create(['animal_id' => $animal->id]);

    $page1 = $this->actingAs($org, 'org')
        ->get(route('org.favorite.index', ['animal_id' => $animal->id]))
        ->viewData('favoritedUsers');

    // 1ページ目に表示されたリンクをそのまま開くと、4人目の応募者が表示される
    $page2 = $this->get($page1->nextPageUrl())->assertOk()->viewData('favoritedUsers');

    expect($page2->pluck('id')->all())->toBe([$favorites->last()->id]);
});

test('動物IDが数字でなくてもエラーにならず、未選択として表示される', function (string $routeName) {
    [$org] = createMatchWithChat();
    $waiting = Animal::factory()->create(['organization_id' => $org->id]);
    Favorite::factory()->create(['animal_id' => $waiting->id]);

    $this->actingAs($org, 'org')
        ->get(route($routeName, ['animal_id' => 'abc']))
        ->assertOk()
        ->assertSee('動物を選択してください');
})->with(['org.favorite.index', 'org.match.index']);

// ===== 承認（approve） =====

test('団体が承認すると、マッチ・チャットが作られ、動物は「マッチ中」になる', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id]);
    $chosen = User::factory()->create();
    $favorite = Favorite::create(['user_id' => $chosen->id, 'animal_id' => $animal->id, 'status' => 'pending']);

    $this->actingAs($org, 'org')
        ->post(route('org.match.approve', $favorite))
        ->assertSessionHas('match_success', 'マッチ承認しました。');

    // 1. 興味ありが matched になる
    expect($favorite->fresh()->status)->toBe('matched');

    // 2. マッチができる
    $match = AdoptionMatch::first();
    expect($match->user_id)->toBe($chosen->id);
    expect($match->status)->toBe('譲渡準備中');

    // 3. チャットができる
    expect($match->chat)->not->toBeNull();
    expect($match->chat->status)->toBe('active');

    // 4. 動物が「マッチ中」になる
    expect($animal->fresh()->adoption_status)->toBe('マッチ中');
});

test('承認すると、同じ動物への他のユーザーの興味ありは「closed（募集終了）」になる', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id]);
    $chosen = Favorite::factory()->create(['animal_id' => $animal->id]);
    $other = Favorite::factory()->create(['animal_id' => $animal->id]);
    $selfCancelled = Favorite::factory()->cancelled()->create(['animal_id' => $animal->id]);
    $otherAnimalFavorite = Favorite::factory()->create(); // 別の動物への興味あり（関係ない）

    $this->actingAs($org, 'org')->post(route('org.match.approve', $chosen));

    // 「自分で取り消した(cancelled)」と区別できるよう、closed という別の状態にする
    expect($other->fresh()->status)->toBe('closed');
    expect($selfCancelled->fresh()->status)->toBe('cancelled'); // 自分で取り消した人はそのまま
    expect($otherAnimalFavorite->fresh()->status)->toBe('pending'); // 影響しない
});

test('他の団体の動物の興味ありは承認できない', function () {
    $org = Organization::factory()->create();
    $favorite = Favorite::factory()->create(); // 別の団体の動物への興味あり

    $this->actingAs($org, 'org')
        ->post(route('org.match.approve', $favorite))
        ->assertForbidden();

    expect(AdoptionMatch::count())->toBe(0);
});

test('すでにマッチしている動物は、二重に承認できない', function () {
    [$org, $animal] = createMatchWithChat();
    $second = Favorite::factory()->create(['animal_id' => $animal->id]);

    $this->actingAs($org, 'org')
        ->post(route('org.match.approve', $second))
        ->assertStatus(400); // 400 = 「リクエストがおかしい」というエラー

    expect(AdoptionMatch::count())->toBe(1);
});

test('返事待ち(pending)ではない興味ありは承認できない', function (string $status) {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id]);
    $favorite = Favorite::factory()->create(['animal_id' => $animal->id, 'status' => $status]);

    $this->actingAs($org, 'org')
        ->post(route('org.match.approve', $favorite))
        ->assertSessionHas('error');

    expect(AdoptionMatch::count())->toBe(0);
    expect($favorite->fresh()->status)->toBe($status);
    expect($animal->fresh()->adoption_status)->toBe('募集中');
})->with(['cancelled', 'closed']);

// ===== 進行状況の変更（updateStatus） =====

test('「譲渡完了」にすると、マッチと動物の両方が「譲渡完了」になる', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();

    $this->actingAs($org, 'org')
        ->patch(route('org.match.status.update', $match), ['status' => '譲渡完了'])
        ->assertSessionHas('success', '進行管理ステータスを更新しました。');

    expect($match->fresh()->status)->toBe('譲渡完了');
    expect($animal->fresh()->adoption_status)->toBe('譲渡完了');
});

test('一度「譲渡完了」にしたら「譲渡準備中」には戻せない', function () {
    [$org, $animal, $user, $match] = createMatchWithChat(['adoption_status' => '譲渡完了']);
    $match->update(['status' => '譲渡完了']);

    $this->actingAs($org, 'org')
        ->patch(route('org.match.status.update', $match), ['status' => '譲渡準備中'])
        ->assertSessionHas('error', '譲渡完了後は、譲渡準備中に戻せません。');

    expect($match->fresh()->status)->toBe('譲渡完了');
    expect($animal->fresh()->adoption_status)->toBe('譲渡完了');
});

test('進行管理の保存ボタンは、譲渡準備中のときだけ表示される', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();
    // マッチ中の動物が他にもいる（譲渡完了後も画面を開ける状態）
    Animal::factory()->create(['organization_id' => $org->id, 'adoption_status' => 'マッチ中']);
    $url = route('org.match.index', ['animal_id' => $animal->id]);

    $this->actingAs($org, 'org')->get($url)->assertOk()->assertSee('保存');

    $match->update(['status' => '譲渡完了']);
    $animal->update(['adoption_status' => '譲渡完了']);

    $this->get($url)->assertOk()->assertSee('進行管理')->assertDontSee('保存');
});

test('譲渡完了の処理が途中で失敗したら、マッチも動物も元の状態のまま', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();
    // お知らせを送る直前でわざとエラーを起こす
    Event::listen(NotificationSending::class, fn () => throw new RuntimeException('送信失敗'));

    $this->actingAs($org, 'org')
        ->patch(route('org.match.status.update', $match), ['status' => '譲渡完了'])
        ->assertStatus(500);

    expect($match->fresh()->status)->toBe('譲渡準備中');
    expect($animal->fresh()->adoption_status)->toBe('マッチ中');
});

test('譲渡完了を保存する前の確認ポップアップの文言が、画面に用意されている', function () {
    [$org, $animal] = createMatchWithChat(['animal_name' => 'タマ']);

    $html = $this->actingAs($org, 'org')
        ->get(route('org.match.index', ['animal_id' => $animal->id]))
        ->assertOk()
        ->getContent();

    // @js() は日本語を \uXXXX の形に変換することがあるため、変換後の文字で比べる
    expect($html)->toContain((string) Illuminate\Support\Js::from('「タマ」を譲渡完了にしますか？'));
    expect($html)->toContain((string) Illuminate\Support\Js::from('一度譲渡完了にすると、譲渡準備中には戻せません。'));
});

test('決められたステータス以外には変更できない', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();

    $this->actingAs($org, 'org')
        ->patch(route('org.match.status.update', $match), ['status' => 'なんでもいい'])
        ->assertSessionHasErrors('status');

    expect($match->fresh()->status)->toBe('譲渡準備中');
});

test('他の団体のマッチのステータスは変更できない', function () {
    [, , , $match] = createMatchWithChat(); // 先頭の団体は使わない（カンマで読み飛ばし）
    $otherOrg = Organization::factory()->create();

    $this->actingAs($otherOrg, 'org')
        ->patch(route('org.match.status.update', $match), ['status' => '譲渡完了'])
        ->assertForbidden();

    expect($match->fresh()->status)->toBe('譲渡準備中');
});

// ===== ユーザーによるマッチのキャンセル（destroy） =====

test('ユーザーがマッチをキャンセルすると、マッチが消え、動物は「募集中」に戻る', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();

    $this->actingAs($user, 'web')
        ->delete(route('matches.destroy', $match))
        ->assertSessionHas('success', 'マッチをキャンセルしました。');

    // assertModelMissing … データベースから消えている
    $this->assertModelMissing($match);
    expect($animal->fresh()->adoption_status)->toBe('募集中');
    expect($user->favorites()->first()->status)->toBe('cancelled');
});

test('マッチがキャンセルされると、承認時に募集終了(closed)になった他のユーザーの興味ありが復活する', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();
    // 承認されたときに自動で募集終了(closed)になっていた、他のユーザーの興味あり
    $other = Favorite::factory()->closed()->create(['animal_id' => $animal->id]);

    $this->actingAs($user, 'web')->delete(route('matches.destroy', $match));

    expect($other->fresh()->status)->toBe('pending');
});

test('マッチがキャンセルされても、ユーザーが自分で取り消した興味ありは復活しない', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();
    // マッチ成立「前」に、自分で興味ありをキャンセルしていたユーザー
    $selfCancelled = Favorite::factory()->cancelled()->create(['animal_id' => $animal->id]);

    $this->actingAs($user, 'web')->delete(route('matches.destroy', $match));

    expect($selfCancelled->fresh()->status)->toBe('cancelled');
});

test('譲渡完了後のマッチはキャンセルできない', function () {
    [$org, $animal, $user, $match] = createMatchWithChat(['adoption_status' => '譲渡完了']);
    $match->update(['status' => '譲渡完了']);

    $this->actingAs($user, 'web')
        ->delete(route('matches.destroy', $match))
        ->assertSessionHas('error');

    $this->assertModelExists($match);
    expect($animal->fresh()->adoption_status)->toBe('譲渡完了');
    expect($user->favorites()->first()->status)->toBe('matched');
});

test('他のユーザーのマッチはキャンセルできない', function () {
    [, , , $match] = createMatchWithChat();

    $this->actingAs(User::factory()->create(), 'web')
        ->delete(route('matches.destroy', $match))
        ->assertForbidden();

    $this->assertModelExists($match);
});

test('対象の動物が0匹でも、管理画面はエラーにならない', function (string $routeName) {
    $this->actingAs(\App\Models\Organization::factory()->create(), 'org')
        ->get(route($routeName))
        ->assertOk()
        ->assertViewHas('noAnimals', true);
})->with(['org.favorite.index', 'org.match.index']);

test('マッチがキャンセルされると、団体はその動物をまた編集できる', function () {
    [$org, $animal, $user, $match] = createMatchWithChat();

    $this->actingAs($user, 'web')->delete(route('matches.destroy', $match));

    $this->actingAs($org, 'org')->get(route('org.animals.edit', $animal))->assertOk();
});