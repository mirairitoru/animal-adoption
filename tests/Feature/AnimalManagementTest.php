<?php

/*
|--------------------------------------------------------------------------
| 保護団体による動物の登録・編集・削除のテスト
|--------------------------------------------------------------------------
| AnimalController の create / store / edit / update / destroy を確かめます。
|
| 確かめるポイントは大きく3つ：
|   1. 正しい入力なら、ちゃんと保存・更新・削除できる
|   2. 間違った入力（未入力・選択肢にない値）はエラーになる（＝バリデーション）
|   3. 他の団体の動物は、編集・削除できない（＝権限チェック）
|
| ■ 画像のテストについて
|   Storage::fake('public') を使うと、本物のフォルダではなく「テスト用の仮のフォルダ」に
|   ファイルが保存されます。テストが終われば消えるので、本物の画像フォルダは汚れません。
*/

use App\Models\AdoptionMatch;
use App\Models\Animal;
use App\Models\Favorite;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

// 登録フォームで送る「正しい入力」の見本。
// テストごとに一部だけ書き換えて使えるよう、関数にしておきます。
function validAnimalInput(array $overrides = []): array
{
    return array_merge([
        'animal_name' => 'ポチ太郎',
        'species' => '犬',
        'age' => 'youth',
        'sex' => 'オス',
        'personality' => ['穏やか', '人懐っこい'],
        'health_status' => 'ワクチン接種済み',
        'comment' => 'よろしくお願いします',
    ], $overrides);
}

// 1×1ピクセルの小さな画像を base64 文字列にしたもの（画面のトリミング機能が送ってくる形式と同じ）
const TINY_IMAGE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

beforeEach(function () {
    $this->org = Organization::factory()->create();
});

// ===== 登録 =====

test('動物の登録画面を開ける', function () {
    $this->actingAs($this->org, 'org')
        ->get(route('org.animals.create'))
        ->assertOk();
});

test('正しく入力すると動物を登録でき、「募集中」になる', function () {
    $response = $this->actingAs($this->org, 'org')
        ->post(route('org.animals.store'), validAnimalInput());

    $response->assertRedirect(route('org.mypage'));

    // assertDatabaseHas … 指定したテーブルに、その内容のデータがあるか
    $this->assertDatabaseHas('animals', [
        'animal_name' => 'ポチ太郎',
        'organization_id' => $this->org->id,   // ログイン中の団体の動物として登録される
        'adoption_status' => '募集中',
    ]);

    // personality（性格）は配列のまま取り出せる
    expect(Animal::first()->personality)->toBe(['穏やか', '人懐っこい']);
});

test('必須項目が空だと登録できない', function (string $field) {
    $response = $this->actingAs($this->org, 'org')
        ->post(route('org.animals.store'), validAnimalInput([$field => null]));

    // assertSessionHasErrors … その項目にエラーメッセージが出ている
    $response->assertSessionHasErrors($field);
    expect(Animal::count())->toBe(0);
})->with(['animal_name', 'species', 'age', 'sex', 'personality']);

test('選択肢にない値は登録できない', function (string $field, mixed $value) {
    $this->actingAs($this->org, 'org')
        ->post(route('org.animals.store'), validAnimalInput([$field => $value]))
        ->assertSessionHasErrors($field);

    expect(Animal::count())->toBe(0);
})->with([
    '種類' => ['species', 'うさぎ'],
    '年齢' => ['age', 'baby'],
    '性別' => ['sex', '不明'],
]);

test('性格に選択肢にない値が入っていると登録できない', function () {
    $this->actingAs($this->org, 'org')
        ->post(route('org.animals.store'), validAnimalInput(['personality' => ['穏やか', 'こわがり']]))
        // 配列の中身のエラーは「personality.番号」で出ます（'こわがり' は2番目なので 1）
        ->assertSessionHasErrors('personality.1');

    expect(Animal::count())->toBe(0);
});

test('画像付きで登録すると、画像も保存される', function () {
    Storage::fake('public');

    $this->actingAs($this->org, 'org')
        ->post(route('org.animals.store'), validAnimalInput([
            // 画面からは「画像の配列を JSON にした文字列」で送られてくる
            'animalImages' => json_encode([TINY_IMAGE, TINY_IMAGE]),
        ]))
        ->assertRedirect(route('org.mypage'));

    $animal = Animal::first();
    expect($animal->images)->toHaveCount(2);

    // assertExists … 仮のフォルダに、そのファイルが保存されている
    Storage::disk('public')->assertExists($animal->images->first()->path);
});

test('画像が6枚以上だとエラーになる', function () {
    Storage::fake('public');

    $this->actingAs($this->org, 'org')
        ->post(route('org.animals.store'), validAnimalInput([
            'animalImages' => json_encode(array_fill(0, 6, TINY_IMAGE)),
        ]))
        ->assertSessionHasErrors('animalImages');

    // エラーなら動物自体も登録されていないのが正しい動き
    expect(Animal::count())->toBe(0);
});

// ===== 編集 =====

test('自分の動物の編集画面を開ける', function () {
    $animal = Animal::factory()->create(['organization_id' => $this->org->id]);

    $this->actingAs($this->org, 'org')
        ->get(route('org.animals.edit', $animal))
        ->assertOk();
});

test('他の団体の動物の編集画面は開けない', function () {
    $othersAnimal = Animal::factory()->create(); // factory が別の団体を自動で作る

    $this->actingAs($this->org, 'org')
        ->get(route('org.animals.edit', $othersAnimal))
        ->assertForbidden();
});

test('マッチ中・譲渡完了の動物は編集画面を開けず、マイページへ戻される', function (string $favoriteStatus, string $matchStatus, string $message) {
    $animal = Animal::factory()->create(['organization_id' => $this->org->id]);
    $user = User::factory()->create();
    Favorite::create(['user_id' => $user->id, 'animal_id' => $animal->id, 'status' => $favoriteStatus]);
    AdoptionMatch::create(['user_id' => $user->id, 'animal_id' => $animal->id, 'status' => $matchStatus]);

    $this->actingAs($this->org, 'org')
        ->get(route('org.animals.edit', $animal))
        ->assertRedirect(route('org.mypage'))
        // assertSessionHas … 画面に出すメッセージ（フラッシュメッセージ）の中身を確認
        ->assertSessionHas('error', $message);
})->with([
    'マッチ中' => ['matched', '譲渡準備中', 'マッチ中のため編集できません'],
    '譲渡完了' => ['matched', '譲渡完了', '譲渡完了のため編集できません'],
]);

test('自分の動物の情報を更新できる', function () {
    $animal = Animal::factory()->create(['organization_id' => $this->org->id, 'animal_name' => '古い名前']);

    $this->actingAs($this->org, 'org')
        ->put(route('org.animals.update', $animal), validAnimalInput(['animal_name' => '新しい名前']))
        ->assertRedirect(route('org.mypage'))
        ->assertSessionHas('success', '動物プロフィールを更新しました');

    // fresh() … データベースから最新の状態を読み直す
    expect($animal->fresh()->animal_name)->toBe('新しい名前');
});

test('他の団体の動物は更新できない', function () {
    $othersAnimal = Animal::factory()->create(['animal_name' => '元の名前']);

    $this->actingAs($this->org, 'org')
        ->put(route('org.animals.update', $othersAnimal), validAnimalInput(['animal_name' => '乗っ取り']))
        ->assertForbidden();

    expect($othersAnimal->fresh()->animal_name)->toBe('元の名前');
});

test('更新時に「削除する画像」を指定すると、その画像が消える', function () {
    Storage::fake('public');
    $animal = Animal::factory()->create(['organization_id' => $this->org->id]);

    // 画像を2枚持っている状態を作る
    Storage::disk('public')->put('animals/keep.jpg', 'dummy');
    Storage::disk('public')->put('animals/delete.jpg', 'dummy');
    $animal->images()->create(['path' => 'animals/keep.jpg', 'sort_order' => 0]);
    $animal->images()->create(['path' => 'animals/delete.jpg', 'sort_order' => 1]);

    $this->actingAs($this->org, 'org')
        ->put(route('org.animals.update', $animal), validAnimalInput([
            // 画面からは画像の URL で「どれを消すか」が送られてくる
            'deletedImages' => json_encode([asset('storage/animals/delete.jpg')]),
        ]));

    expect($animal->images()->pluck('path')->all())->toBe(['animals/keep.jpg']);
    Storage::disk('public')->assertMissing('animals/delete.jpg');
    Storage::disk('public')->assertExists('animals/keep.jpg');
});

// ===== 削除 =====

test('他の団体の動物は削除できない', function () {
    $othersAnimal = Animal::factory()->create();

    $this->actingAs($this->org, 'org')
        ->delete(route('org.animals.destroy', $othersAnimal))
        ->assertForbidden();

    // assertModelExists … そのデータがまだデータベースに残っている
    $this->assertModelExists($othersAnimal);
});

test('マッチがある動物は削除できない', function () {
    [$org, $animal] = createMatchWithChat();

    $this->actingAs($org, 'org')
        ->from(route('org.mypage'))
        ->delete(route('org.animals.destroy', $animal))
        ->assertRedirect(route('org.mypage'))
        ->assertSessionHas('error', 'マッチ中の動物は削除できません');

    $this->assertModelExists($animal);
});
