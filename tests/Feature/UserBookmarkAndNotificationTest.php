<?php

use App\Models\AdoptionMatch;
use App\Models\Animal;
use App\Models\Bookmark;
use App\Models\Chat;
use App\Models\Favorite;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\UserChatMessageNotification;
use App\Notifications\UserCompleteNotification;
use App\Notifications\UserFavoriteClosedNotification;
use App\Notifications\UserMatchNotification;

// マッチ済みの状態を作る
function makeMatch(): array
{
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id, 'adoption_status' => 'マッチ中']);
    $user = User::factory()->create();
    $match = AdoptionMatch::create(['user_id' => $user->id, 'animal_id' => $animal->id, 'status' => '譲渡準備中']);
    Chat::create(['match_id' => $match->id, 'status' => 'active']);

    return [$org, $animal, $user, $match];
}

// ===== ログアウト =====

test('ユーザーのログアウトはヘッダーではなくサイドメニューにある', function () {
    $user = User::factory()->create();

    $html = $this->actingAs($user, 'web')->get(route('user.mypage'))->assertOk()->getContent();

    $header = substr($html, 0, strpos($html, '</header>'));
    expect($header)->not->toContain('action="' . route('logout') . '"');
    expect($html)->toContain('action="' . route('logout') . '"');
});

// ===== マイページのメニュー =====

// with([...]) … 同じテストを、ルート名を変えながら1画面ずつ実行する
test('どの画面のメニューからでも、マイページの各一覧へ移動できる', function (string $routeName) {
    $html = $this->actingAs(User::factory()->create(), 'web')->get(route($routeName))->assertOk()->getContent();

    // 「#index」だけだと他の画面では反応しないため、マイページのURLが付いていることを確認する
    expect($html)
        ->toMatch('/href="' . preg_quote(route('user.mypage'), '/') . '#index"[^>]*>\s*興味ありリスト一覧/')
        ->toMatch('/href="' . preg_quote(route('user.mypage'), '/') . '#match"[^>]*>\s*マッチした動物一覧/');
})->with([
    'マイページ' => 'user.mypage',
    'プロフィール編集' => 'mypage.edit',
    'チャット一覧' => 'user.chat.index',
    'お気に入り一覧' => 'bookmarks.index',
    'お知らせ' => 'user.notifications.index',
]);

test('マイページに、メニューの移動先（#index・#match）が1つずつある', function () {
    $html = $this->actingAs(User::factory()->create(), 'web')->get(route('user.mypage'))->assertOk()->getContent();

    // id は1画面に1つだけ（重複すると正しい位置へ移動できないことがある）
    expect(substr_count($html, 'id="index"'))->toBe(1);
    expect(substr_count($html, 'id="match"'))->toBe(1);
});

test('サイドバーは、お気に入り一覧とお知らせには表示しない', function (string $routeName, int $menuCount) {
    $html = $this->actingAs(User::factory()->create(), 'web')->get(route($routeName))->assertOk()->getContent();

    // スマホメニューは全画面にあるので、サイドバーがある画面は2つ、ない画面は1つになる
    expect(substr_count($html, '【ユーザーマイページ】'))->toBe($menuCount);
})->with([
    'マイページ（あり）' => ['user.mypage', 2],
    'お気に入り一覧（なし）' => ['bookmarks.index', 1],
    'お知らせ（なし）' => ['user.notifications.index', 1],
]);

// ===== お気に入り =====

test('ユーザーは動物をお気に入りに追加・解除でき、「興味あり」や団体への通知には影響しない', function () {
    $user = User::factory()->create();
    $animal = Animal::factory()->create();

    $this->actingAs($user, 'web')->post(route('bookmarks.store', $animal))->assertRedirect();
    $this->actingAs($user, 'web')->post(route('bookmarks.store', $animal));

    expect($user->bookmarks()->count())->toBe(1);
    expect(Favorite::count())->toBe(0);
    expect($animal->organization->notifications()->count())->toBe(0);

    $this->actingAs($user, 'web')->delete(route('bookmarks.destroy', $animal))->assertRedirect();
    expect($user->bookmarks()->count())->toBe(0);
});

test('お気に入り一覧には自分のお気に入りだけが表示される', function () {
    $user = User::factory()->create();
    $mine = Animal::factory()->create(['animal_name' => 'ポチ太郎']);
    $others = Animal::factory()->create(['animal_name' => 'タマ次郎']);
    Bookmark::create(['user_id' => $user->id, 'animal_id' => $mine->id]);
    Bookmark::create(['user_id' => User::factory()->create()->id, 'animal_id' => $others->id]);

    $this->actingAs($user, 'web')
        ->get(route('bookmarks.index'))
        ->assertOk()
        ->assertSee('ポチ太郎')
        ->assertDontSee('タマ次郎');
});

test('動物一覧にユーザー用のお気に入りボタンが表示される', function () {
    $user = User::factory()->create();
    $animal = Animal::factory()->create();
    Bookmark::create(['user_id' => $user->id, 'animal_id' => $animal->id]);

    $this->actingAs($user, 'web')
        ->get(route('animals'))
        ->assertOk()
        ->assertSee(route('bookmarks.destroy', $animal), false)
        ->assertSee('data-bookmarked="true"', false);
});

test('団体の動物一覧にはお気に入りボタンが表示されない', function () {
    Animal::factory()->create();

    $this->actingAs(Organization::factory()->create(), 'org')
        ->get(route('animals'))
        ->assertOk()
        ->assertDontSee('/bookmarks/', false);
});

test('団体はお気に入りを使えない', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create();

    $this->actingAs($org, 'org')->post(route('bookmarks.store', $animal))->assertRedirect();
    expect(Bookmark::count())->toBe(0);
});

// ===== お知らせ（通知） =====

test('団体が承認するとユーザーにマッチ成立、他の興味ありユーザーに募集終了が届く', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id]);
    $chosen = User::factory()->create();
    $other = User::factory()->create();
    $favorite = Favorite::create(['user_id' => $chosen->id, 'animal_id' => $animal->id, 'status' => 'pending']);
    Favorite::create(['user_id' => $other->id, 'animal_id' => $animal->id, 'status' => 'pending']);

    $this->actingAs($org, 'org')->post(route('org.match.approve', $favorite))->assertRedirect();

    $notification = $chosen->notifications()->first();
    expect($notification->type)->toBe(UserMatchNotification::class);
    expect($notification->data['url'])->toBe(route('user.chat.show', AdoptionMatch::first(), absolute: false));

    expect($other->notifications()->first()->type)->toBe(UserFavoriteClosedNotification::class);
});

test('団体からチャットが届くとユーザーに通知され、未読の間は1件にまとまる', function () {
    [$org, $animal, $user, $match] = makeMatch();

    $this->actingAs($org, 'org')->post(route('org.chat.store', $match), ['message' => 'こんにちは'])->assertRedirect();
    $this->actingAs($org, 'org')->post(route('org.chat.store', $match), ['message' => '面談の日程はいかがですか'])->assertRedirect();

    $chatNotifications = $user->notifications()->where('type', UserChatMessageNotification::class)->get();
    expect($chatNotifications)->toHaveCount(1);
    expect($chatNotifications->first()->data['message'])->toContain('面談の日程はいかがですか');
});

test('ユーザーが送ったチャットではユーザー自身に通知されない', function () {
    [$org, $animal, $user, $match] = makeMatch();

    $this->actingAs($user, 'web')->post(route('user.chat.store', $match), ['message' => 'よろしくお願いします']);

    expect($user->notifications()->count())->toBe(0);
});

test('譲渡完了にするとユーザーに通知される', function () {
    [$org, $animal, $user, $match] = makeMatch();

    $this->actingAs($org, 'org')
        ->patch(route('org.match.status.update', $match), ['status' => '譲渡完了'])
        ->assertRedirect();

    expect($user->notifications()->first()->type)->toBe(UserCompleteNotification::class);
});

test('譲渡完了の通知を開くと、その動物のチャット画面へ移動する', function () {
    [$org, $animal, $user, $match] = makeMatch();
    $match->update(['status' => '譲渡完了']);
    $user->notify(new UserCompleteNotification($match));
    $notification = $user->notifications()->first();

    $this->actingAs($user, 'web')
        ->get(route('notifications.show', $notification->id))
        ->assertRedirect(route('user.chat.show', $match));

    expect($notification->fresh()->read_at)->not->toBeNull();

    // 譲渡完了後もチャット画面を開ける
    $this->actingAs($user, 'web')
        ->get(route('user.chat.show', $match))
        ->assertOk()
        ->assertSee($animal->animal_name);
});

test('ユーザーのヘッダーに最近の通知と未読件数が表示される', function () {
    [$org, $animal, $user, $match] = makeMatch();
    $user->notify(new UserMatchNotification($match));

    $html = $this->actingAs($user, 'web')->get(route('user.mypage'))->assertOk()->getContent();

    expect($html)
        ->toContain('最近の通知')
        ->toContain('未読 1件')
        ->toContain('の興味ありを承認しました')
        ->toContain(route('user.notifications.index'));

    // スマホメニューにも表示
    $menu = substr($html, strpos($html, 'id="mobile-menu"'));
    expect($menu)->toContain('icon-bullhorn')->toContain('お気に入り');
});

test('ユーザーは通知を開くと既読になり、通知一覧で確認できる', function () {
    [$org, $animal, $user, $match] = makeMatch();
    $user->notify(new UserMatchNotification($match));
    $notification = $user->notifications()->first();

    $this->actingAs($user, 'web')
        ->get(route('notifications.show', $notification->id))
        ->assertRedirect(route('user.chat.show', $match));

    expect($notification->fresh()->read_at)->not->toBeNull();

    $this->actingAs($user, 'web')
        ->get(route('user.notifications.index'))
        ->assertOk()
        ->assertSee('マッチ成立');
});

test('他人の通知は開けない（団体とユーザーのIDが同じでも）', function () {
    [$org, $animal, $user, $match] = makeMatch();
    $user->notify(new UserMatchNotification($match));
    $notification = $user->notifications()->first();

    // 別ユーザー
    $this->actingAs(User::factory()->create(), 'web')
        ->get(route('notifications.show', $notification->id))
        ->assertForbidden();

    // 同じIDの団体
    $sameIdOrg = Organization::find($user->id) ?? Organization::factory()->create(['id' => $user->id]);
    $this->actingAs($sameIdOrg, 'org')
        ->get(route('notifications.show', $notification->id))
        ->assertForbidden();
});

// ===== 動物カードの見た目 =====

test('動物カードのお気に入りボタンは画像の右上に重ねて表示される', function () {
    $user = User::factory()->create();
    $animal = Animal::factory()->create();

    $html = $this->actingAs($user, 'web')->get(route('animals'))->assertOk()->getContent();

    // 画像の右上（absolute top-2 right-2）にお気に入り追加ボタンがある
    expect($html)
        ->toMatch('/absolute top-2 right-2 z-10">\s*<form method="POST" action="' . preg_quote(route('bookmarks.store', $animal->id), '/') . '"/')
        ->toContain('aria-label="お気に入りに追加"');
});

test('性格タグは名前などと同じ真ん中の列に中央揃えで、改行しない', function () {
    $user = User::factory()->create();
    Animal::factory()->create(['personality' => ['好奇心旺盛']]);

    $html = $this->actingAs($user, 'web')->get(route('animals'))->assertOk()->getContent();

    expect($html)
        // 真ん中の列（2列目）に入っている＝ col-span-2 を使っていない
        ->toMatch('/性格:<\/span>.*?<div class="flex justify-center gap-2">/s')
        ->not->toContain('col-span-2 flex justify-center')
        // 改行しない
        ->toContain('rounded-md whitespace-nowrap');
});

test('お気に入りに追加した動物は、興味ありリストの詳細でも「お気に入り済み」になる', function () {
    $user = User::factory()->create();
    $bookmarked = Animal::factory()->create();
    $notBookmarked = Animal::factory()->create();

    // 2匹とも興味ありを送り、1匹だけお気に入りに追加
    Favorite::create(['user_id' => $user->id, 'animal_id' => $bookmarked->id, 'status' => 'pending']);
    Favorite::create(['user_id' => $user->id, 'animal_id' => $notBookmarked->id, 'status' => 'pending']);
    Bookmark::create(['user_id' => $user->id, 'animal_id' => $bookmarked->id]);

    $html = $this->actingAs($user, 'web')->get(route('user.mypage'))->assertOk()->getContent();

    // 詳細ボタン（data-id="動物ID" … data-bookmarked="true/false"）
    expect($html)
        ->toMatch('/data-id="' . $bookmarked->id . '"[^>]*data-bookmarked="true"/s')
        ->toMatch('/data-id="' . $notBookmarked->id . '"[^>]*data-bookmarked="false"/s');
});

test('他のユーザーのお気に入りは「済み」にならない', function () {
    $user = User::factory()->create();
    $animal = Animal::factory()->create();
    Favorite::create(['user_id' => $user->id, 'animal_id' => $animal->id, 'status' => 'pending']);
    Bookmark::create(['user_id' => User::factory()->create()->id, 'animal_id' => $animal->id]);

    $this->actingAs($user, 'web')
        ->get(route('user.mypage'))
        ->assertOk()
        ->assertSee('data-bookmarked="false"', false)
        ->assertDontSee('data-bookmarked="true"', false);
});

test('マイページの片方の一覧をページ送りしても、もう片方のページ番号が残る', function () {
    $user = User::factory()->create();
    Animal::factory()->count(4)->create(['adoption_status' => '募集中'])
        ->each(fn ($a) => Favorite::create(['user_id' => $user->id, 'animal_id' => $a->id, 'status' => 'pending']));
    Animal::factory()->count(4)->create(['adoption_status' => 'マッチ中'])
        ->each(fn ($a) => AdoptionMatch::create(['user_id' => $user->id, 'animal_id' => $a->id, 'status' => '譲渡準備中']));

    // 興味ありリストを2ページ目にした状態で、マッチ一覧の「2ページ目」リンクを確認
    $this->actingAs($user, 'web')
        ->get(route('user.mypage', ['pending_page' => 2]))
        ->assertOk()
        ->assertSee('pending_page=2&amp;matched_page=2#match', false);
});
