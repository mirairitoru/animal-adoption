<?php

/*
| ログイン・ログアウトのテスト
| ※ 最初は Laravel Breeze の初期テスト（/login を使う）でしたが、
|   このアプリはログイン画面が「/」、送信先が /user/login・/org/login なので、
|   アプリの実際の作りに合わせて書き直しています。
*/

use App\Models\Organization;
use App\Models\User;

test('ログイン画面（トップ /）が表示できる', function () {
    $this->get(route('home'))->assertOk();
});

test('ユーザーは正しいメールアドレスとパスワードでログインできる', function () {
    // factory で作ったユーザーのパスワードは 'password'（UserFactory に書いてある）
    $user = User::factory()->create();

    $response = $this->post(route('user.login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    // assertAuthenticatedAs … このユーザーでログイン中になった（'web' はユーザー用）
    $this->assertAuthenticatedAs($user, 'web');
    $response->assertRedirect(route('animals'));
});

test('ユーザーはパスワードが違うとログインできない', function () {
    $user = User::factory()->create();

    $response = $this->post(route('user.login'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    // assertGuest … ログインしていない状態のまま
    $this->assertGuest('web');
    // assertSessionHasErrors … エラーメッセージが返ってきている
    $response->assertSessionHasErrors('email');
});

test('保護団体は正しいメールアドレスとパスワードでログインできる', function () {
    $org = Organization::factory()->create();

    $response = $this->post(route('org.login'), [
        'email' => $org->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($org, 'org');
    $response->assertRedirect(route('animals'));
});

test('保護団体はパスワードが違うとログインできない', function () {
    $org = Organization::factory()->create();

    $this->post(route('org.login'), [
        'email' => $org->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest('org');
});

test('ユーザーはログアウトできる', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'web')->post(route('logout'));

    $this->assertGuest('web');
});

test('保護団体はログアウトできる', function () {
    $org = Organization::factory()->create();

    $this->actingAs($org, 'org')->post(route('org.logout'));

    $this->assertGuest('org');
});


// ===== ログインの総当たり対策 =====
// 同じメールアドレス＋IP で 5 回失敗すると、正しいパスワードでも 60 秒間ログインできない

test('パスワードを5回間違えると、正しいパスワードでもしばらくログインできない', function (string $routeName, string $guard, string $model) {
    $account = $model::factory()->create();

    foreach (range(1, 5) as $_) {
        $this->post(route($routeName), ['email' => $account->email, 'password' => 'wrong-password']);
    }

    $this->post(route($routeName), ['email' => $account->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('試行回数が多すぎます');
    $this->assertGuest($guard);
})->with([
    'ユーザー' => ['user.login', 'web', User::class],
    '保護団体' => ['org.login', 'org', Organization::class],
]);

test('時間がたてば、またログインできる', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $_) {
        $this->post(route('user.login'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $this->travel(61)->seconds();

    $this->post(route('user.login'), ['email' => $user->email, 'password' => 'password']);

    $this->assertAuthenticatedAs($user, 'web');
});

test('IPを変えても、同じメールアドレスへの失敗は20回までしかできない', function () {
    $user = User::factory()->create();

    // 4回ずつ IP を変えて合計20回失敗（IP ごとの上限 5 回には届かない）
    foreach (range(1, 20) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.intdiv($i - 1, 4)])
            ->post(route('user.login'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
        ->post(route('user.login'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest('web');
});

test('ユーザーの失敗回数は保護団体のログインには影響しない', function () {
    $email = 'same@example.com';
    User::factory()->create(['email' => $email]);
    $org = Organization::factory()->create(['email' => $email]);

    foreach (range(1, 5) as $_) {
        $this->post(route('user.login'), ['email' => $email, 'password' => 'wrong-password']);
    }

    $this->post(route('org.login'), ['email' => $email, 'password' => 'password']);

    $this->assertAuthenticatedAs($org, 'org');
});

test('団体のログインに失敗すると、団体タブを開いた状態で戻る', function () {
    $org = Organization::factory()->create();

    $this->from('/')->followingRedirects()
        ->post(route('org.login'), ['email' => $org->email, 'password' => 'wrong', 'role' => 'org'])
        ->assertSee('data-login-type="org"', false);
});

test('団体で空欄のまま送っても、団体タブのまま戻る', function () {
    $this->from('/')->followingRedirects()
        ->post(route('org.login'), ['email' => '', 'password' => '', 'role' => 'org'])
        ->assertSee('data-login-type="org"', false);
});

test('最初に開いたときはユーザータブ', function () {
    $this->get('/')->assertSee('data-login-type="user"', false);
});