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
