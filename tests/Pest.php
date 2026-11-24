<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Unit テストでもモデル（データベース）やバリデーション（Laravel の機能）を使うため、
// Feature と同じく Laravel を起動し、テストごとにデータベースをリセットします。
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * マッチ成立済み（チャットあり）の状態をまとめて作るヘルパー
 * 戻り値：[保護団体, 動物, ユーザー, マッチ, チャット]
 *
 * 使い方：[$org, $animal, $user, $match, $chat] = createMatchWithChat();
 */
function createMatchWithChat(array $animalAttributes = []): array
{
    $org = \App\Models\Organization::factory()->create();
    $animal = \App\Models\Animal::factory()->create(array_merge([
        'organization_id' => $org->id,
        'adoption_status' => 'マッチ中',
    ], $animalAttributes));
    $user = \App\Models\User::factory()->create();

    // 実際のアプリと同じく「興味あり(matched)」→「マッチ」→「チャット」の順に作る
    \App\Models\Favorite::create(['user_id' => $user->id, 'animal_id' => $animal->id, 'status' => 'matched']);
    $match = \App\Models\AdoptionMatch::create(['user_id' => $user->id, 'animal_id' => $animal->id, 'status' => '譲渡準備中']);
    $chat = \App\Models\Chat::create(['match_id' => $match->id, 'status' => 'active']);

    return [$org, $animal, $user, $match, $chat];
}
