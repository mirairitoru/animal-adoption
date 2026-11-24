<?php

/*
| 会員登録のテスト
| ※ Breeze の初期テストは name 項目を送っていましたが、このアプリは
|   ユーザー：user_name / nickname、保護団体：org_name / contact_name を使うので書き直しています。
*/

use App\Models\Organization;
use App\Models\User;

test('会員登録画面が表示できる', function () {
    $this->get(route('register'))->assertOk();
});

test('ユーザーとして会員登録すると、ログイン状態になる', function () {
    $response = $this->post(route('register'), [
        'role' => 'user',
        'user_name' => 'テスト太郎',
        'nickname' => 'たろう',
        'email' => 'taro@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    // assertDatabaseHas … データベースにそのデータが保存されている
    $this->assertDatabaseHas('users', ['email' => 'taro@example.com', 'nickname' => 'たろう']);
    $this->assertAuthenticatedAs(User::where('email', 'taro@example.com')->first(), 'web');
    $response->assertRedirect(route('animals'));
});

test('保護団体として会員登録すると、ログイン状態になる', function () {
    $response = $this->post(route('register'), [
        'role' => 'organization',
        'org_name' => 'テスト保護団体',
        'contact_name' => '担当 花子',
        'email' => 'org@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertDatabaseHas('organizations', ['email' => 'org@example.com', 'org_name' => 'テスト保護団体']);
    $this->assertAuthenticatedAs(Organization::where('email', 'org@example.com')->first(), 'org');
    $response->assertRedirect(route('animals'));
});

test('パスワードが確認用と一致しないと登録できない', function () {
    $response = $this->post(route('register'), [
        'role' => 'user',
        'user_name' => 'テスト太郎',
        'nickname' => 'たろう',
        'email' => 'taro@example.com',
        'password' => 'password',
        'password_confirmation' => 'different',
    ]);

    $response->assertSessionHasErrors('password');
    // assertDatabaseMissing … データベースに保存されて「いない」
    $this->assertDatabaseMissing('users', ['email' => 'taro@example.com']);
});
