<?php

use App\Models\Animal;
use App\Models\Organization;
use App\Models\User;

// ===== ログアウト確認ポップアップ =====

test('ログアウトボタンは直接送信せず、確認ポップアップを開く（団体・ユーザー）', function ($guard, $factory, $page, $logoutRoute) {
    $actor = $factory::factory()->create();

    $html = $this->actingAs($actor, $guard)->get(route($page))->assertOk()->getContent();

    expect($html)
        ->toContain('本当にログアウトしますか？')
        ->toContain('action="' . route($logoutRoute) . '"')
        ->toContain("\$dispatch('confirm-action'")
        ->not->toMatch('/<button type="submit"[^>]*>\s*ログアウト/');
})->with([
    '団体' => ['org', Organization::class, 'org.mypage.edit', 'org.logout'],
    'ユーザー' => ['web', User::class, 'user.mypage', 'logout'],
]);

test('ログアウト自体はこれまで通りできる', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'web')->post(route('logout'))->assertRedirect();
    $this->assertGuest('web');
});

// ===== 完了・エラーメッセージのポップアップ =====

test('興味ありを追加すると、完了メッセージがポップアップで表示される', function () {
    $user = User::factory()->create();
    $animal = Animal::factory()->create();

    $this->actingAs($user, 'web')
        ->from(route('animals'))
        ->post(route('favorites.store', $animal))
        ->assertRedirect(route('animals'));

    $this->actingAs($user, 'web')
        ->get(route('animals'))
        ->assertSee('興味ありに追加しました')
        ->assertSee('setTimeout(() => show = false', false)
        ->assertSee('role="status"', false);
});

test('エラーメッセージもポップアップで表示される', function () {
    $user = User::factory()->create();
    $animal = Animal::factory()->create();

    $this->actingAs($user, 'web')->from(route('animals'))->post(route('favorites.store', $animal));
    // 2回目は「すでに興味あり登録されています」
    $this->actingAs($user, 'web')->from(route('animals'))->post(route('favorites.store', $animal));

    $this->actingAs($user, 'web')
        ->get(route('animals'))
        ->assertSee('すでに興味あり登録されています')
        ->assertSee('role="alert"', false);
});

test('メッセージがなければポップアップは出ない', function () {
    $this->actingAs(User::factory()->create(), 'web')
        ->get(route('animals'))
        ->assertDontSee('role="status"', false)
        ->assertDontSee('role="alert"', false);
});

// ===== 動物の削除確認ポップアップ =====

test('動物の削除ボタンはブラウザ標準のconfirmではなく確認ポップアップを開く', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id, 'animal_name' => 'ポチ太郎']);

    $html = $this->actingAs($org, 'org')->get(route('org.mypage'))->assertOk()->getContent();

    expect($html)
        ->toContain('action="' . route('org.animals.destroy', $animal->id) . '"')
        ->toContain('「ポチ太郎」を本当に削除しますか？')
        ->toContain('削除すると元に戻せません。')
        ->not->toContain("confirm('本当に削除しますか？')");
});

test('動物の削除自体はこれまで通りできる', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id]);

    $this->actingAs($org, 'org')
        ->delete(route('org.animals.destroy', $animal->id))
        ->assertRedirect(route('org.mypage'));

    expect(Animal::find($animal->id))->toBeNull();
});

// ===== 動物が1匹もいない時のメッセージ =====

test('団体マイページ：動物がいない時はTOPと同じテイストのメッセージと登録ボタンが出る', function () {
    $org = Organization::factory()->create();

    $this->actingAs($org, 'org')
        ->get(route('org.mypage'))
        ->assertOk()
        ->assertSee('登録している動物は<span class="text-[#F5A04A]">まだいません</span>', false)
        ->assertSee('font-maru', false)
        ->assertSee('＋ 新しい動物を登録');
});

test('TOP：動物がいない時はTOPと同じテイストのメッセージが出る', function () {
    $this->actingAs(User::factory()->create(), 'web')
        ->get(route('animals'))
        ->assertOk()
        ->assertSee('まだ新しい<span class="text-[#F5A04A]">パートナー</span>が登録されていません', false);
});
