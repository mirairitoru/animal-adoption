<?php

use App\Models\AdoptionMatch;
use App\Models\Chat;
use App\Models\Organization;

test('ダミーデータ（DatabaseSeeder）がエラーなく作れ、つながりが正しい', function () {
    $this->seed();

    expect(AdoptionMatch::count())->toBe(4);   // マッチ中3 + 譲渡完了1
    expect(Chat::count())->toBe(4);

    // 1匹の動物にマッチは1件だけ
    expect(AdoptionMatch::select('animal_id')->groupBy('animal_id')->havingRaw('count(*) > 1')->count())->toBe(0);

    // ダミーのお知らせを開ける（今回のエラーの再発防止）
    $org = Organization::where('email', 'test-org3@example.com')->first();
    $this->actingAs($org, 'org')
        ->get(route('notifications.show', $org->notifications()->first()->id))
        ->assertRedirect();
});