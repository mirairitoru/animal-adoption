<?php

/*
|--------------------------------------------------------------------------
| アクセス制限（ログイン・権限）のテスト
|--------------------------------------------------------------------------
| このアプリには「ユーザー（'web'）」と「保護団体（'org'）」の2種類のログインがあります。
| ここでは「入ってはいけない人が、ページに入れないようになっているか」を確かめます。
|
| ・ログインしていない人   → トップ（/）へ戻される
| ・ユーザーが団体用ページ → トップ（/）へ戻される
| ・団体がユーザー用ページ → トップ（/）へ戻される
|
| ※ 戻し先は bootstrap/app.php の redirectGuestsTo(...) で「home」に設定されています。
*/

use App\Models\Organization;
use App\Models\User;


// ->with([...]) は「データセット」という機能です。
// 同じテストを、リストの値を1つずつ入れ替えて何回も実行してくれます。
// （同じようなテストを何個もコピペしなくて済みます）

test('ログインしていないと、ログインが必要なページは開けない', function (string $url) {
    // actingAs を使わない ＝ ログインしていない状態
    $this->get($url)->assertRedirect(route('home'));
})->with([
    '動物一覧' => '/animals',
    'ユーザーのマイページ' => '/mypage',
    'お気に入り一覧' => '/bookmarks',
    'ユーザーのチャット' => '/chat',
    '団体のマイページ' => '/org/mypage',
    '動物の登録画面' => '/org/animals/create',
    '団体のチャット' => '/org/chat',
]);

test('ユーザーは保護団体用のページを開けない', function (string $url) {
    $user = User::factory()->create();

    $this->actingAs($user, 'web')->get($url)->assertRedirect(route('home'));
})->with([
    '団体のマイページ' => '/org/mypage',
    '動物の登録画面' => '/org/animals/create',
    '興味あり管理' => '/org/favorite',
    'マッチ管理' => '/org/match',
    '団体のチャット' => '/org/chat',
]);

test('保護団体はユーザー用のページを開けない', function (string $url) {
    $org = Organization::factory()->create();

    $this->actingAs($org, 'org')->get($url)->assertRedirect(route('home'));
})->with([
    'ユーザーのマイページ' => '/mypage',
    'お気に入り一覧' => '/bookmarks',
    'お知らせ一覧' => '/mypage/notifications',
    'ユーザーのチャット' => '/chat',
]);

test('ログイン中にトップ（/）を開くと、動物一覧へ移動する', function (string $guard, string $model) {
    $actor = $model::factory()->create();

    $this->actingAs($actor, $guard)->get(route('home'))->assertRedirect('/animals');
})->with([
    'ユーザー' => ['web', User::class],
    '保護団体' => ['org', Organization::class],
]);

test('団体登録用のURLは、団体を選んだ状態の登録画面へ移動する', function () {
    $this->get('/org/register')->assertRedirect('/register?role=organization');
});
