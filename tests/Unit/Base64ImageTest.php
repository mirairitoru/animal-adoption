<?php

use App\Support\Base64Image;

const PNG_1PX = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

test('正しい画像なら中身（バイナリ）を返す', function () {
    expect(Base64Image::decode(PNG_1PX))->toBeString();
});

test('画像として読めないものは受け付けない', function (mixed $value) {
    expect(Base64Image::decode($value))->toBeNull();
})->with([
    'HTML を png と偽装'    => 'data:image/png;base64,' . base64_encode('<script>alert(1)</script>'),
    'data URI の形でない'   => 'hello',
    'base64 が壊れている'   => 'data:image/png;base64,@@@@',
    '許可していない形式(gif)' => 'data:image/gif;base64,R0lGODlhAQABAAAAACw=',
    '空文字'               => '',
    '文字列でない'          => [['a']],
]);

test('上限より長いデータは、中身を読む前に断る', function () {
    $tooLong = 'data:image/png;base64,' . str_repeat('A', Base64Image::MAX_LENGTH + 1);

    expect(Base64Image::decode($tooLong))->toBeNull();
});