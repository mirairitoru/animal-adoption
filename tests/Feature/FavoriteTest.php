<?php

/*
|--------------------------------------------------------------------------
| 「興味あり」の送信・キャンセルのテスト（ユーザー側）
|--------------------------------------------------------------------------
| FavoriteController の store（送る）と destroy（キャンセル）を確かめます。
|
| ※ 画面にメッセージが出るかは PopupTest.php で確認済みなので、
|   ここでは「データベースがどう変わるか」「団体に通知が届くか」を中心に確かめます。
|
| ■ 興味あり（favorites テーブル）の status の意味
|   pending   … 送信済み（団体の返事待ち）
|   matched   … 団体が承認してマッチ成立
|   cancelled … キャンセルされた
|   closed    … 他のユーザーとのマッチ成立により募集終了（マッチがキャンセルされると pending に戻る）
*/

use App\Models\Animal;
use App\Models\Favorite;
use App\Models\User;
use App\Notifications\FavoriteNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('興味ありを送ると「pending」で保存され、保護団体に通知が届く', function () {
    // Notification::fake() … 通知を「本当には送らず、送ったかどうかだけ記録する」モードにする
    Notification::fake();
    $animal = Animal::factory()->create();

    $this->actingAs($this->user, 'web')
        ->post(route('favorites.store', $animal))
        ->assertRedirect();

    $this->assertDatabaseHas('favorites', [
        'user_id' => $this->user->id,
        'animal_id' => $animal->id,
        'status' => 'pending',
    ]);

    // assertSentTo(送り先, 通知の種類) … その相手に、その通知が送られたか
    Notification::assertSentTo($animal->organization, FavoriteNotification::class);
});

test('募集中ではない動物には興味ありを送れない', function () {
    Notification::fake();
    $animal = Animal::factory()->create(['adoption_status' => 'マッチ中']);

    $this->actingAs($this->user, 'web')
        ->post(route('favorites.store', $animal))
        ->assertSessionHas('error', 'この動物は現在申請できません');

    expect(Favorite::count())->toBe(0);
    // assertNothingSent … 通知は1件も送られていない
    Notification::assertNothingSent();
});

test('一度キャンセルした動物に、もう一度興味ありを送れる', function () {
    $animal = Animal::factory()->create();
    // キャンセル済みのデータがある状態
    $favorite = Favorite::create(['user_id' => $this->user->id, 'animal_id' => $animal->id, 'status' => 'cancelled']);

    $this->actingAs($this->user, 'web')
        ->post(route('favorites.store', $animal))
        ->assertSessionHas('success', '興味ありに追加しました');

    // 新しい行は増えず、同じデータが「pending」に戻る
    // （favorites テーブルは user_id と animal_id の組み合わせが重複できない作りのため）
    expect(Favorite::count())->toBe(1);
    expect($favorite->fresh()->status)->toBe('pending');
});

test('興味ありをキャンセルすると「cancelled」になる（データ自体は残る）', function () {
    $favorite = Favorite::create([
        'user_id' => $this->user->id,
        'animal_id' => Animal::factory()->create()->id,
        'status' => 'pending',
    ]);

    $this->actingAs($this->user, 'web')
        ->delete(route('favorites.destroy', $favorite->id))
        ->assertSessionHas('success', '興味ありをキャンセルしました');

    expect($favorite->fresh()->status)->toBe('cancelled');
});

test('保護団体は興味ありを送れない', function () {
    $org = \App\Models\Organization::factory()->create();
    $animal = Animal::factory()->create();

    $this->actingAs($org, 'org')
        ->post(route('favorites.store', $animal))
        ->assertRedirect(route('home'));

    expect(Favorite::count())->toBe(0);
});
