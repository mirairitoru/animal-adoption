<?php

use App\Models\Animal;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\FavoriteNotification;

test('ヘッダーのお知らせに最近の通知の内容と未読件数が表示される', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id, 'animal_name' => 'ポチ太郎']);
    $user = User::factory()->create(['nickname' => 'たなか']);

    $org->notify(new FavoriteNotification($user, $animal));

    $this->actingAs($org, 'org')
        ->get(route('org.mypage.edit'))
        ->assertOk()
        ->assertSee('最近の通知')
        ->assertSee('たなかさんが「ポチ太郎」に興味ありしました')
        ->assertSee('未読 1件');
});

test('ヘッダーのお知らせは最新5件まで表示される', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->create();

    // 1号 → 6号 の順に1分ずつずらして通知
    foreach (range(1, 6) as $i) {
        $animal = Animal::factory()->create(['organization_id' => $org->id, 'animal_name' => "動物{$i}号"]);
        $this->travel(1)->minutes();
        $org->notify(new FavoriteNotification($user, $animal));
    }
    $this->travelBack();

    $response = $this->actingAs($org, 'org')->get(route('org.mypage.edit'))->assertOk();

    $response->assertSee('動物6号')->assertSee('動物2号')->assertDontSee('動物1号');
});

test('通知を開くと既読になり該当ページへ移動する', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id]);
    $org->notify(new FavoriteNotification(User::factory()->create(), $animal));

    $notification = $org->notifications()->first();

    $this->actingAs($org, 'org')
        ->get(route('notifications.show', $notification->id))
        ->assertRedirect(route('org.favorite.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('団体のログアウトはヘッダーではなくサイドメニューにある', function () {
    $org = Organization::factory()->create();

    $html = $this->actingAs($org, 'org')->get(route('org.mypage.edit'))->assertOk()->getContent();

    // ヘッダー部分にはログアウトがない
    $header = substr($html, 0, strpos($html, '</header>'));
    expect($header)->not->toContain(route('org.logout'));

    // サイドメニューにはある
    expect(substr_count($html, 'action="' . route('org.logout') . '"'))->toBeGreaterThan(0);
});

test('団体のお気に入りボタンは「興味あり」と同じく押せない', function () {
    $org = Organization::factory()->create();
    Animal::factory()->create();

    $this->actingAs($org, 'org')
        ->get(route('animals'))
        ->assertOk()
        ->assertSee('お気に入り(利用不可)')
        ->assertDontSee('/bookmarks/', false);
});

test('スマホのハンバーガーメニュー内にお知らせ（アイコン・未読件数付き）がある', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id, 'animal_name' => 'ミケ子']);
    $org->notify(new FavoriteNotification(User::factory()->create(), $animal));
    $org->notify(new FavoriteNotification(User::factory()->create(), $animal));

    $html = $this->actingAs($org, 'org')->get(route('org.mypage.edit'))->assertOk()->getContent();

    $menu = substr($html, strpos($html, 'id="mobile-menu"'));
    $menu = substr($menu, 0, strpos($menu, '</nav>'));

    expect($menu)
        ->toContain('icon-bullhorn')
        ->toContain('お知らせ')
        ->toContain('「ミケ子」に興味ありしました')
        ->toMatch('/お知らせ\s*<span[^>]*>\s*2\s*<\/span>/');
});

test('未読がなければバッジは表示されない', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id]);
    $org->notify(new FavoriteNotification(User::factory()->create(), $animal));
    $org->unreadNotifications->markAsRead();

    $this->actingAs($org, 'org')
        ->get(route('org.mypage.edit'))
        ->assertOk()
        ->assertDontSee('未読 1件');
});
