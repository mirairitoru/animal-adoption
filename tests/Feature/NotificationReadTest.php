<?php

/*
|--------------------------------------------------------------------------
| お知らせの「既読にする」ボタンのテスト
|--------------------------------------------------------------------------
| NotificationController@read を確かめます。
| （通知を開いて既読にする show は OrgHeaderNotificationTest.php などで確認済み）
*/

use App\Models\Animal;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\FavoriteNotification;

test('自分の通知は「既読にする」で既読にできる', function () {
    $org = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $org->id]);
    $org->notify(new FavoriteNotification(User::factory()->create(), $animal));
    $notification = $org->notifications()->first();

    $this->actingAs($org, 'org')
        ->from(route('org.mypage'))
        ->post(route('notifications.read', $notification->id))
        ->assertRedirect(route('org.mypage'));   // 元の画面に戻る

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('他の団体の通知は既読にできない', function () {
    $owner = Organization::factory()->create();
    $animal = Animal::factory()->create(['organization_id' => $owner->id]);
    $owner->notify(new FavoriteNotification(User::factory()->create(), $animal));
    $notification = $owner->notifications()->first();

    $this->actingAs(Organization::factory()->create(), 'org')
        ->post(route('notifications.read', $notification->id))
        ->assertForbidden();

    // 未読のまま
    expect($notification->fresh()->read_at)->toBeNull();
});
