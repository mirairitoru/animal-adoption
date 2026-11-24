<?php

/*
|--------------------------------------------------------------------------
| 【Unit テスト】Animal モデル
|--------------------------------------------------------------------------
| ■ Feature テストと Unit テストのちがい
|   Feature テスト … 画面を開く・フォームを送るなど「ユーザーの操作」を丸ごと試す
|   Unit テスト    … モデルのメソッドなど「部品1つ」だけを取り出して試す
|
|   Unit テストは画面を通さないので、
|   ・どの部品が壊れたのかがすぐ分かる
|   ・実行が速い
|   というメリットがあります。
|
| ここでは app/Models/Animal.php のメソッドを1つずつ確かめます。
*/

use App\Models\AdoptionMatch;
use App\Models\Animal;
use App\Models\Favorite;

// ===== 年齢の表示ラベル =====

test('年齢コードから表示用のラベルと補足が取り出せる', function (string $age, string $label, string $sub) {
    // new Animal([...]) … データベースに保存せずに、モデルだけ作る（create より速い）
    $animal = new Animal(['age' => $age]);

    // age_label / age_sub は getAgeLabelAttribute() / getAgeSubAttribute() が返す値
    expect($animal->age_label)->toBe($label);
    expect($animal->age_sub)->toBe($sub);
})->with([
    ['growth', '成長', '(0~1歳)'],
    ['youth', '青年', '(2~5歳)'],
    ['adult', '中年', '(6~9歳)'],
    ['senior', 'シニア', '(10歳以上)'],
]);

test('知らない年齢コードのときはラベルが null になる（エラーにならない）', function () {
    $animal = new Animal(['age' => 'unknown']);

    expect($animal->age_label)->toBeNull();
    expect($animal->age_sub)->toBeNull();
});

// ===== 初期値・型変換 =====

test('募集状況を指定しないと「募集中」になる', function () {
    expect((new Animal())->adoption_status)->toBe('募集中');
});

test('性格（personality）は配列として保存・取り出しできる', function () {
    $animal = Animal::factory()->create(['personality' => ['穏やか', '甘えん坊']]);

    // データベース上は文字列(JSON)だが、取り出すと配列に戻っている（$casts の働き）
    expect($animal->fresh()->personality)->toBe(['穏やか', '甘えん坊']);
});

// ===== 編集できるかどうか（canEdit） =====

test('マッチも興味あり(matched)もなければ編集できる', function () {
    $animal = Animal::factory()->create();
    Favorite::factory()->create(['animal_id' => $animal->id]); // pending はOK

    expect($animal->canEdit())->toBeTrue();
    expect($animal->can_edit)->toBeTrue();   // 画面用の can_edit 属性も同じ結果になる
});

test('興味ありが matched になっていると編集できない', function () {
    $animal = Animal::factory()->create();
    Favorite::factory()->matched()->create(['animal_id' => $animal->id]);

    expect($animal->canEdit())->toBeFalse();
    expect($animal->can_edit)->toBeFalse();
});

test('譲渡準備中・譲渡完了のマッチがあると編集できない', function (string $status) {
    $animal = Animal::factory()->create();
    AdoptionMatch::factory()->create(['animal_id' => $animal->id, 'status' => $status]);

    expect($animal->canEdit())->toBeFalse();
    expect($animal->can_edit)->toBeFalse();
})->with(['譲渡準備中', '譲渡完了']);

// ===== トップ画像 =====

test('topImage は並び順(sort_order)がいちばん小さい画像を返す', function () {
    $animal = Animal::factory()->create();
    $animal->images()->create(['path' => 'animals/second.jpg', 'sort_order' => 1]);
    $animal->images()->create(['path' => 'animals/first.jpg', 'sort_order' => 0]);

    expect($animal->topImage()->path)->toBe('animals/first.jpg');
});

test('画像がなければ topImage は null', function () {
    expect(Animal::factory()->create()->topImage())->toBeNull();
});
