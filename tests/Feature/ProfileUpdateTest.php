<?php

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

const TINY_PROFILE_IMAGE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

// ===== ユーザー =====

test('ユーザーはプロフィール編集画面を開ける', function () {
    $this->actingAs(User::factory()->create(), 'web')
        ->get(route('mypage.edit'))
        ->assertOk();
});

test('ユーザーはプロフィールを更新できる', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'web')
        ->post(route('mypage.update'), [
            'nickname' => 'あたらしいなまえ',
            'residence_area' => '大阪府',
            'user_age' => 30,
            'self_introduction' => '猫が好きです',
        ])
        ->assertRedirect(route('user.mypage'))
        ->assertSessionHas('success', 'プロフィールを更新しました');

    // refresh() … $user の中身をデータベースの最新状態に入れ替える
    $user->refresh();
    expect($user->nickname)->toBe('あたらしいなまえ');
    expect($user->residence_area)->toBe('大阪府');
    expect($user->user_age)->toBe(30);
});

test('ユーザーのプロフィールは入力ミスがあると更新できない', function (array $input, string $errorField) {
    $user = User::factory()->create(['nickname' => 'もとのなまえ']);

    $this->actingAs($user, 'web')
        ->post(route('mypage.update'), $input)
        ->assertSessionHasErrors($errorField);

    expect($user->fresh()->nickname)->toBe('もとのなまえ');
})->with([
    'ニックネームが空' => [['nickname' => ''], 'nickname'],
    '年齢が数字でない' => [['nickname' => 'なまえ', 'user_age' => 'にじゅう'], 'user_age'],
    '年齢が0' => [['nickname' => 'なまえ', 'user_age' => 0], 'user_age'],
]);

test('ユーザーはプロフィール画像を登録・削除できる', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    // 登録
    $this->actingAs($user, 'web')->post(route('mypage.update'), [
        'nickname' => $user->nickname,
        'cropped_image' => TINY_PROFILE_IMAGE,
    ]);

    $path = $user->fresh()->image->path;
    Storage::disk('public')->assertExists($path);

    // 削除（画面の「画像を削除」は deleteUserImage=1 を送る）
    // ※ 2回目のリクエストでは fresh() で読み直したユーザーでログインします。
    //   同じ $user を使い回すと、1回目に読み込んだ「画像なし」の状態が残ってしまうためです。
    //   （本物のアプリでは、リクエストのたびにユーザーをデータベースから読み直しています）
    $this->actingAs($user->fresh(), 'web')->post(route('mypage.update'), [
        'nickname' => $user->nickname,
        'deleteUserImage' => '1',
    ]);

    expect($user->fresh()->image)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('ユーザー：画像として読めないデータを送ると、プロフィールは更新されない', function () {
    $user = User::factory()->create(['nickname' => '元の名前']);

    $this->actingAs($user, 'web')
        ->post(route('mypage.update'), [
            'nickname' => '新しい名前',
            'cropped_image' => 'data:image/png;base64,' . base64_encode('not image'),
        ])
        ->assertSessionHasErrors('cropped_image');

    expect($user->fresh()->nickname)->toBe('元の名前');
});

test('ユーザー：プロフィール画像を登録し直すと、古い画像は消える', function () {
    Storage::fake('public');
    Storage::disk('public')->put('user/old.jpg', 'x');
    $user = User::factory()->create();
    $user->image()->create(['path' => 'user/old.jpg']);

    $this->actingAs($user, 'web')->post(route('mypage.update'), [
        'nickname' => $user->nickname,
        'cropped_image' => TINY_PROFILE_IMAGE,
    ]);

    $newPath = $user->fresh()->image->path;
    expect($newPath)->not->toBe('user/old.jpg');
    Storage::disk('public')->assertMissing('user/old.jpg');
    Storage::disk('public')->assertExists($newPath);
});

// ===== 保護団体 =====

test('団体はプロフィールを更新できる', function () {
    $org = Organization::factory()->create();

    $this->actingAs($org, 'org')
        ->post(route('org.mypage.update'), [
            'org_name' => 'あたらしい保護団体',
            'contact_name' => '担当 次郎',
            'location' => '北海道',
        ])
        ->assertRedirect(route('org.mypage'))
        ->assertSessionHas('success', 'プロフィール更新しました');

    $org->refresh();
    expect($org->org_name)->toBe('あたらしい保護団体');
    expect($org->location)->toBe('北海道');
});

test('団体のプロフィールは必須項目が空だと更新できない', function (string $field) {
    $org = Organization::factory()->create();
    $input = ['org_name' => 'テスト保護団体', 'contact_name' => '担当者', $field => ''];

    $this->actingAs($org, 'org')
        ->post(route('org.mypage.update'), $input)
        ->assertSessionHasErrors($field);
})->with(['org_name', 'contact_name']);

test('団体はプロフィール画像を登録でき、登録し直すと古い画像は消える', function () {
    Storage::fake('public');
    $org = Organization::factory()->create();
    $input = ['org_name' => 'テスト保護団体', 'contact_name' => '担当者', 'cropped_image' => TINY_PROFILE_IMAGE];

    $this->actingAs($org, 'org')->post(route('org.mypage.update'), $input);
    $oldPath = $org->fresh()->image->path;

    // uniqid() で名前を付けているので、同じマイクロ秒にならないよう少しだけ待つ
    usleep(10);
    // 2回目は fresh() で読み直した団体でログイン（理由はユーザーの画像テストと同じ）
    $this->actingAs($org->fresh(), 'org')->post(route('org.mypage.update'), $input);
    $newPath = $org->fresh()->image->path;

    expect($newPath)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($newPath);
});

test('団体：画像として読めないデータを送ると、プロフィールは更新されない', function () {
    $org = Organization::factory()->create(['org_name' => '元の名前']);

    $this->actingAs($org, 'org')
        ->post(route('org.mypage.update'), [
            'org_name' => '新しい名前',
            'contact_name' => '担当 次郎',
            'location' => '北海道',
            'cropped_image' => 'data:image/png;base64,' . base64_encode('not image'),
        ])
        ->assertSessionHasErrors('cropped_image');

    expect($org->fresh()->org_name)->toBe('元の名前');
});