<?php

/*
|--------------------------------------------------------------------------
| 【Unit テスト】入力チェック（バリデーション）のルール
|--------------------------------------------------------------------------
| app/Http/Requests/ の各 Request クラスの rules() を、画面を通さずに直接試します。
|
| ■ 書き方
|   Validator::make(入力データ, ルール) でチェックを実行し、
|   ->fails() が true なら「エラーあり」、false なら「OK」です。
|
| ■ 境界値テスト
|   「100文字まで」なら「100文字はOK」「101文字はNG」のように、
|   ちょうど境目の値を試すのがコツです。バグは境目で起きやすいからです。
*/

use App\Http\Requests\RegisterRequest;
use App\Http\Requests\StoreAnimalRequest;
use App\Http\Requests\UpdateMatchStatusRequest;
use App\Http\Requests\UpdateOrganizationProfileRequest;
use App\Http\Requests\UpdateUserProfileRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

// 入力データとルールを渡して「エラーがあるか」を返す小さな関数
function validationFails(array $data, array $rules): bool
{
    return Validator::make($data, $rules)->fails();
}

// ===== 会員登録（RegisterRequest） =====

test('会員登録は、ユーザーと団体で必須項目が切り替わる', function () {
    // Request クラスに入力を入れてから rules() を呼ぶ（role によってルールが変わるため）
    $userRules = RegisterRequest::create('/register', 'POST', ['role' => 'user'])->rules();
    $orgRules = RegisterRequest::create('/register', 'POST', ['role' => 'organization'])->rules();

    // array_keys … ルールが設定されている項目名の一覧
    expect(array_keys($userRules))->toBe(['user_name', 'nickname', 'email', 'password']);
    expect(array_keys($orgRules))->toBe(['org_name', 'contact_name', 'email', 'password']);
});

test('会員登録：パスワードは8文字以上(ユーザー用)', function () {
    $rules = RegisterRequest::create('/register', 'POST', ['role' => 'user'])->rules();
    $base = ['user_name' => '山田', 'nickname' => 'やま', 'email' => 'a@example.com'];

    expect(validationFails($base + ['password' => '1234567', 'password_confirmation' => '1234567'], $rules))->toBeTrue();
    expect(validationFails($base + ['password' => '12345678', 'password_confirmation' => '12345678'], $rules))->toBeFalse();
});

test('会員登録：パスワードは8文字以上(保護団体用)', function () {
    $rules = RegisterRequest::create('/register', 'POST', ['role' => 'organization'])->rules();
    $base = ['org_name' => '鈴木', 'contact_name' => 'すず', 'email' => 'b@example.com'];

    expect(validationFails($base + ['password' => '1234567', 'password_confirmation' => '1234567'], $rules))->toBeTrue();
    expect(validationFails($base + ['password' => '12345678', 'password_confirmation' => '12345678'], $rules))->toBeFalse();
});

test('会員登録：登録済みのメールアドレスは使えない(ユーザー用)', function () {
    User::factory()->create(['email' => 'used@example.com']);
    $rules = RegisterRequest::create('/register', 'POST', ['role' => 'user'])->rules();

    $fails = validationFails([
        'user_name' => '山田', 'nickname' => 'やま', 'email' => 'used@example.com',
        'password' => 'password', 'password_confirmation' => 'password',
    ], $rules);

    expect($fails)->toBeTrue();
});

test('会員登録：登録済みのメールアドレスは使えない(保護団体用)', function () {
    Organization::factory()->create(['email' => 'org@example.com']);
    $rules = RegisterRequest::create('/register', 'POST', ['role' => 'organization'])->rules();

    $fails = validationFails([
        'org_name' => '鈴木', 'nickname' => 'すず', 'email' => 'org@example.com',
        'password' => 'password', 'password_confirmation' => 'password',
    ], $rules);

    expect($fails)->toBeTrue();
});

// ===== 動物の登録（StoreAnimalRequest） =====

test('動物登録：正しい入力ならOK', function () {
    $fails = validationFails([
        'animal_name' => 'ポチ',
        'species' => '犬',
        'age' => 'growth',
        'sex' => 'オス',
        'personality' => ['穏やか'],
    ], (new StoreAnimalRequest())->rules());

    expect($fails)->toBeFalse();
});

test('動物登録：性格は「配列」で送る必要がある', function () {
    $fails = validationFails([
        'animal_name' => 'ポチ', 'species' => '犬', 'age' => 'growth', 'sex' => 'オス',
        'personality' => '穏やか',   // 配列ではなく文字列
    ], (new StoreAnimalRequest())->rules());

    expect($fails)->toBeTrue();
});

// ===== マッチの進行状況（UpdateMatchStatusRequest） =====

test('進行状況は「譲渡準備中」「譲渡完了」だけ選べる', function (string $status, bool $shouldFail) {
    expect(validationFails(['status' => $status], (new UpdateMatchStatusRequest())->rules()))->toBe($shouldFail);
})->with([
    ['譲渡準備中', false],
    ['譲渡完了', false],
    ['募集中', true],
    ['', true],
]);

// ===== ユーザーのプロフィール（UpdateUserProfileRequest） =====

test('ユーザープロフィール：年齢は1以上', function () {
    $rules = (new UpdateUserProfileRequest())->rules();

    expect(validationFails(['nickname' => 'a', 'user_age' => 0], $rules))->toBeTrue();
    expect(validationFails(['nickname' => 'a', 'user_age' => 1], $rules))->toBeFalse();
});

// ===== エラーメッセージとルールのずれ =====

test('エラーメッセージに書いてある上限・下限と、実際のルールが一致している', function (string $class, string $field, string $ok, string $ng) {
    $rules = (new $class())->rules();
    // その項目だけを試す（他の必須項目のエラーに邪魔されないように）
    $fieldRules = [$field => $rules[$field]];

    expect(validationFails([$field => $ok], $fieldRules))->toBeFalse("「{$ok}」はOKのはず");
    expect(validationFails([$field => $ng], $fieldRules))->toBeTrue("「{$ng}」はNGのはず");
})->with([
    // [Requestクラス, 項目, OKのはずの値, NGのはずの値]  ※ メッセージの文言を正として作っています
    '動物の名前「100文字以内」' => [StoreAnimalRequest::class, 'animal_name', str_repeat('あ', 100), str_repeat('あ', 101)],
    'ニックネーム「255文字以内」' => [UpdateUserProfileRequest::class, 'nickname', str_repeat('あ', 255), str_repeat('あ', 256)],
    '年齢「120以下」' => [UpdateUserProfileRequest::class, 'user_age', '120', '121'],
    '団体名「3文字以上」' => [UpdateOrganizationProfileRequest::class, 'org_name', 'あいう', 'あい'],
    '担当者名「1文字以上」' => [UpdateOrganizationProfileRequest::class, 'contact_name', 'あ', ''],
]);
