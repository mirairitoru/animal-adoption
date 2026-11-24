<?php

/*
|--------------------------------------------------------------------------
| 動物一覧の検索・詳細モーダルのテスト
|--------------------------------------------------------------------------
| AnimalController の index（一覧・検索）と、一覧から開く詳細モーダルのデータを確かめます。
|
| 検索のテストのコツ：
|   「ヒットするはずの動物」と「ヒットしないはずの動物」を両方作って、
|    前者が表示され(assertSee)、後者が表示されない(assertDontSee)ことを確認します。
|    片方だけだと「何でも表示している」「何も表示していない」バグを見逃してしまいます。
*/

use App\Models\Animal;
use App\Models\User;

// beforeEach … このファイルの「各テストの前に毎回」実行される準備処理です。
// $this->user に入れておくと、テストの中で $this->user として使えます。
beforeEach(function () {
    $this->user = User::factory()->create();
});

test('一覧には「募集中」の動物だけが表示される', function () {
    Animal::factory()->create(['animal_name' => 'ボシュウチュウ']);
    Animal::factory()->create(['animal_name' => 'マッチチュウ', 'adoption_status' => 'マッチ中']);
    Animal::factory()->create(['animal_name' => 'ジョウトカンリョウ', 'adoption_status' => '譲渡完了']);

    $this->actingAs($this->user, 'web')
        ->get(route('animals'))
        ->assertOk()
        ->assertSee('ボシュウチュウ')
        ->assertDontSee('マッチチュウ')
        ->assertDontSee('ジョウトカンリョウ');
});

test('名前（キーワード）で部分一致検索できる', function () {
    Animal::factory()->create(['animal_name' => 'ポチ太郎']);
    Animal::factory()->create(['animal_name' => 'ミケ子']);

    // route('animals', [...]) と書くと「/animals?keyword=ポチ」のような URL になります
    $this->actingAs($this->user, 'web')
        ->get(route('animals', ['keyword' => 'ポチ']))
        ->assertOk()
        ->assertSee('ポチ太郎')
        ->assertDontSee('ミケ子');
});

test('種類・性別・年齢で絞り込める', function (string $param, string $hit, string $miss) {
    Animal::factory()->create(['animal_name' => 'アタリ', $param => $hit]);
    Animal::factory()->create(['animal_name' => 'ハズレ', $param => $miss]);

    // 検索フォームはチェックボックス（species[] など）なので、値は「配列」で送られます
    $this->actingAs($this->user, 'web')
        ->get(route('animals', [$param => [$hit]]))
        ->assertOk()
        ->assertSee('アタリ')
        ->assertDontSee('ハズレ');
})->with([
    '種類' => ['species', '犬', '猫'],
    '性別' => ['sex', 'オス', 'メス'],
    '年齢' => ['age', 'senior', 'growth'],
]);

test('性格で絞り込める（どれか1つでも当てはまればヒット）', function () {
    Animal::factory()->create(['animal_name' => 'オダヤカ', 'personality' => ['穏やか']]);
    Animal::factory()->create(['animal_name' => 'アマエンボウ', 'personality' => ['甘えん坊', 'マイペース']]);
    Animal::factory()->create(['animal_name' => 'オクビョウ', 'personality' => ['臆病']]);

    // personality は配列で送る（画面のチェックボックスと同じ）
    $this->actingAs($this->user, 'web')
        ->get(route('animals', ['personality' => ['穏やか', '甘えん坊']]))
        ->assertOk()
        ->assertSee('オダヤカ')
        ->assertSee('アマエンボウ')
        ->assertDontSee('オクビョウ');
});

test('一覧は1ページ16件ずつ表示される', function () {
    // count(17) … 17匹まとめて作る
    Animal::factory()->count(17)->create();

    $response = $this->actingAs($this->user, 'web')->get(route('animals'))->assertOk();

    // viewData('animals') … コントローラーが画面に渡したデータを取り出せます
    expect($response->viewData('animals'))->toHaveCount(16);
    expect($response->viewData('animals')->total())->toBe(17);
});

test('興味ありを送った動物は、一覧で「興味あり済み」として扱われる', function () {
    $favorited = Animal::factory()->create();
    $notFavorited = Animal::factory()->create();
    $this->user->favorites()->create(['animal_id' => $favorited->id, 'status' => 'pending']);

    $animals = $this->actingAs($this->user, 'web')->get(route('animals'))->viewData('animals');

    // firstWhere('id', ...) … 一覧の中から指定した id の動物を取り出す
    expect($animals->firstWhere('id', $favorited->id)->isFavorited)->toBeTrue();
    expect($animals->firstWhere('id', $notFavorited->id)->isFavorited)->toBeFalse();
});

test('一覧の「詳細情報」ボタンに、モーダルで表示する内容が入っている', function () {
    // 動物の詳細は、別ページではなく一覧のモーダル（components/modal）で表示します。
    // モーダルの中身は「詳細情報」ボタンの data-〇〇 属性から JavaScript が読み取って表示するので、
    // ボタンに正しいデータが入っているかを確認します。
    $animal = Animal::factory()->create([
        'animal_name' => 'ポチ太郎',
        'health_status' => 'ワクチン接種済み',
        'comment' => '人懐っこい子です',
    ]);

    $this->actingAs($this->user, 'web')
        ->get(route('animals'))
        ->assertOk()
        ->assertSee('data-id="' . $animal->id . '"', false)
        ->assertSee('data-animal_name="ポチ太郎"', false)
        ->assertSee('data-health_status="ワクチン接種済み"', false)
        ->assertSee('data-comment="人懐っこい子です"', false)
        ->assertSee('data-org_name="' . e($animal->organization->org_name) . '"', false);
});

test('種類を複数選ぶと、どちらかに当てはまる動物がヒットする', function () {
    Animal::factory()->create(['animal_name' => 'イヌノコ', 'species' => '犬']);
    Animal::factory()->create(['animal_name' => 'ネコノコ', 'species' => '猫']);
    Animal::factory()->create(['animal_name' => 'ソノタノコ', 'species' => 'その他']);

    $this->actingAs($this->user, 'web')
        ->get(route('animals', ['species' => ['犬', '猫']]))
        ->assertOk()
        ->assertSee('イヌノコ')
        ->assertSee('ネコノコ')
        ->assertDontSee('ソノタノコ');
});
