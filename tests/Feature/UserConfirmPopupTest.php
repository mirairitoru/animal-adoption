<?php

/*
|--------------------------------------------------------------------------
| 【お手本テスト】ユーザー側の確認ポップアップ
|--------------------------------------------------------------------------
| このファイルは「テストの書き方のお手本」として、1行ずつコメントを付けています。
| 詳しい説明は docs/testing-guide.md を見てください。
|
| テストの基本の流れ（3ステップ）
|   1. 準備   … テスト用のデータ（ユーザー・動物など）を作る
|   2. 実行   … 画面を開く / ボタンを押す（＝リクエストを送る）
|   3. 確認   … 結果が期待どおりかチェックする（assert / expect）
|
| ※ テスト用のデータは「testing」データベースに作られ、テストが終わるたびに
|   自動で消えます。開発中のデータ（laravel データベース）には影響しません。
*/

// 使うモデルを読み込む（PHP の決まり文句）
use App\Models\AdoptionMatch;
use App\Models\Animal;
use App\Models\Chat;
use App\Models\Favorite;
use App\Models\User;

// test('テストの名前', function () { ...中身... });
// 名前は「何を確かめるテストか」を日本語で書くと、結果が読みやすくなります。
test('興味ありのキャンセルボタンを押すと、確認ポップアップが開く', function () {

    // ===== 1. 準備 =====
    // factory() は「それっぽいダミーデータ」を自動で作ってくれる機能です。
    // （database/factories/ の中に作り方が書いてあります）
    $user = User::factory()->create();
    $animal = Animal::factory()->create(['animal_name' => 'ポチ太郎']); // 名前だけ指定

    // このユーザーが「ポチ太郎」に興味ありを送った状態を作る
    Favorite::create([
        'user_id' => $user->id,
        'animal_id' => $animal->id,
        'status' => 'pending',
    ]);

    // ===== 2. 実行 =====
    // actingAs($user, 'web') … このユーザーでログインした状態にする
    //   ※ 'web' はユーザー用、'org' は保護団体用のログインです
    // get(route('user.mypage')) … マイページを開く
    $response = $this->actingAs($user, 'web')->get(route('user.mypage'));

    // ===== 3. 確認 =====
    // assertOk() … 画面がエラーなく表示された（ステータス 200）
    $response->assertOk();

    // assertSee('文字') … 画面（HTML）にその文字が含まれている
    $response->assertSee('「ポチ太郎」の興味ありをキャンセルしますか？');
    $response->assertSee('保護団体へ送った「興味あり」が取り消されます。');

    // assertDontSee('文字') … 画面にその文字が「含まれていない」
    // 以前のブラウザ標準の確認ウィンドウ（confirm）が残っていないことを確認
    $response->assertDontSee("confirm('本当に削除しますか？')", false);
    // ↑ 第2引数の false は「HTML をそのまま比べる」という意味です
    //   （記号 ' や < > を含む文字を探すときに付けます）
});

test('マッチのキャンセルボタンを押すと、確認ポップアップが開く', function () {
    // 1. 準備：マッチが成立している状態を作る
    $user = User::factory()->create();
    $animal = Animal::factory()->create(['animal_name' => 'タマ', 'adoption_status' => 'マッチ中']);
    $match = AdoptionMatch::create([
        'user_id' => $user->id,
        'animal_id' => $animal->id,
        'status' => '譲渡準備中',
    ]);
    Chat::create(['match_id' => $match->id, 'status' => 'active']);

    // 2. 実行：マイページを開く
    $response = $this->actingAs($user, 'web')->get(route('user.mypage'));

    // 3. 確認：ポップアップの文言が出ている
    // （メソッドは「->」でつなげて続けて書くこともできます）
    $response
        ->assertOk()
        ->assertSee('「タマ」とのマッチをキャンセルしますか？')
        ->assertSee('マッチが解除され、この子は再び「募集中」に戻ります。');
});

test('ポップアップで「キャンセルする」を押すと、興味ありが取り消される', function () {
    // ポップアップの「キャンセルする」ボタンは、最終的に元のフォームを送信します。
    // なので「フォームを送信したとき」の結果を確かめれば、処理が正しく動くか確認できます。

    // 1. 準備
    $user = User::factory()->create();
    $animal = Animal::factory()->create();
    $favorite = Favorite::create([
        'user_id' => $user->id,
        'animal_id' => $animal->id,
        'status' => 'pending',
    ]);

    // 2. 実行：キャンセルのフォームを送信する（DELETE リクエスト）
    $response = $this->actingAs($user, 'web')
        ->from(route('user.mypage'))                      // 「マイページから送信した」ことにする
        ->delete(route('favorites.destroy', $favorite->id));

    // 3. 確認
    // assertRedirect … 送信後、マイページに戻ってくる
    $response->assertRedirect(route('user.mypage'));

    // expect(値)->toBe(期待する値) … 値が期待どおりか確認する書き方
    // fresh() はデータベースから最新の状態を読み直すメソッドです
    expect($favorite->fresh()->status)->toBe('cancelled');
});

test('他の人の興味ありはキャンセルできない', function () {
    // 「やってはいけない操作がちゃんと防がれているか」を確かめるのも大事なテストです。

    // 1. 準備：Aさんの興味ありを作る
    $owner = User::factory()->create();
    $favorite = Favorite::create([
        'user_id' => $owner->id,
        'animal_id' => Animal::factory()->create()->id,
        'status' => 'pending',
    ]);

    // 2. 実行：別のBさんでログインして、Aさんの興味ありを消そうとする
    $response = $this->actingAs(User::factory()->create(), 'web')
        ->delete(route('favorites.destroy', $favorite->id));

    // 3. 確認：見つからない（404）になり、Aさんの興味ありは消えていない
    $response->assertNotFound();
    expect($favorite->fresh()->status)->toBe('pending');
});
