<?php

/*
|--------------------------------------------------------------------------
| 【Unit テスト】Chat モデル・Message モデル
|--------------------------------------------------------------------------
| app/Models/Chat.php と app/Models/Message.php のメソッドを確かめます。
|
| ※ これらのメソッドは今はコントローラーから使われていませんが、
|   モデルに用意されている「部品」なので、正しく動くことを確認しておきます。
|   （今後チャットの終了・ブロック機能を作るときに、そのまま使えます）
*/

use App\Models\Chat;
use App\Models\Message;

// ===== Chat =====

test('作ったばかりのチャットは active（やり取りできる状態）', function () {
    $chat = Chat::factory()->create();

    expect($chat->isActive())->toBeTrue();
});

test('close() / block() でチャットの状態が変わり、active ではなくなる', function (string $method, string $expected) {
    $chat = Chat::factory()->create();

    // $chat->$method() … 変数に入ったメソッド名で呼び出す（close() や block() になる）
    $chat->$method();

    expect($chat->fresh()->status)->toBe($expected);
    expect($chat->fresh()->isActive())->toBeFalse();
})->with([
    'close' => ['close', 'closed'],
    'block' => ['block', 'blocked'],
]);

// ===== Message =====

test('markAsRead() で既読にでき、isReadBy() で確認できる', function () {
    $message = Message::factory()->create(['chat_id' => Chat::factory()->create()->id]);

    // 最初はだれも読んでいない
    expect($message->isReadBy('user'))->toBeFalse();

    $message->markAsRead('user', 1);

    // load('reads') … reads（既読データ）をデータベースから読み直す
    expect($message->load('reads')->isReadBy('user'))->toBeTrue();
    // ユーザーが読んでも、団体が読んだことにはならない
    expect($message->isReadBy('organization'))->toBeFalse();
});

test('同じ人が何回 markAsRead() しても、既読データは1件のまま', function () {
    $message = Message::factory()->create(['chat_id' => Chat::factory()->create()->id]);

    $message->markAsRead('user', 1);
    $message->markAsRead('user', 1);

    expect($message->reads()->count())->toBe(1);
});
