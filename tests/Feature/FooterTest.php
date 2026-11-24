<?php

use App\Models\Organization;

test('フッターに4つの項目だけが表示される', function () {
    $org = Organization::factory()->create();

    $html = $this->actingAs($org, 'org')->get(route('org.mypage.edit'))->assertOk()->getContent();
    $footer = substr($html, strpos($html, '<footer'));

    expect($footer)
        ->toContain('このサービスについて')
        ->toContain(route('about'))
        ->toContain('利用の流れ')
        ->toContain(route('flow'))
        ->toContain('よくある質問')
        ->toContain(route('faq'))
        ->toContain('ページ上部へ戻る')
        ->not->toContain('ログアウト')
        ->not->toContain('マイページ');
});

test('案内ページはログインなしで表示できる', function (string $route, string $text) {
    $this->get(route($route))->assertOk()->assertSee($text);
})->with([
    ['about', '保護団体で新しい家族を待つ犬や猫'],
    ['flow', '「興味あり」を送る'],
    ['faq', '利用に料金はかかりますか？'],
]);

test('案内ページはログイン中（団体）でも表示できる', function () {
    $org = Organization::factory()->create();

    foreach (['about', 'flow', 'faq'] as $route) {
        $this->actingAs($org, 'org')->get(route($route))->assertOk();
    }
});
