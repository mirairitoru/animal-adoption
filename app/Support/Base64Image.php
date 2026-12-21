<?php

namespace App\Support;

/**
 * 画面から送られてくる base64 画像（data:image/...;base64,...）を安全に取り出すヘルパー
 *
 * 画像でないデータや大きすぎるデータを、そのまま公開ディスクに保存しないために使う。
 */
class Base64Image
{
    // 1枚あたりの上限（デコード後のバイト数）
    // トリミング画面は幅3000px・画質最高のJPEGを送るため、余裕を持たせている
    public const MAX_BYTES = 10 * 1024 * 1024;

    // base64 文字列の上限（MAX_BYTES を base64 にした長さ ＋ 先頭の data:image/...;base64, の分）
    public const MAX_LENGTH = 14_000_000;

    public const ERROR_MESSAGE = '画像の形式が正しくないか、サイズが大きすぎます（1枚10MBまで）';

    private const ALLOWED_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    /**
     * 画像として正しければ中身（バイナリ）を返す。正しくなければ null を返す
     */
    public static function decode(mixed $value): ?string
    {
        if(!is_string($value) || !preg_match('/^data:image\/[\w.+-]+;base64,/', $value, $matches)) {
            return null;
        }

        $base64 = str_replace(' ', '+', substr($value, strlen($matches[0])));

        // デコードする前に長さで弾く（大きなデータでメモリを使わないため）
        if(strlen($base64) > self::MAX_LENGTH) {
            return null;
        }

        $binary = base64_decode($base64, true);

        if($binary === false || strlen($binary) > self::MAX_BYTES) {
            return null;
        }

        // 中身が本当に画像（JPEG / PNG / WebP）か確認する
        $info = @getimagesizefromstring($binary);

        if($info === false || !in_array($info[2], self::ALLOWED_TYPES, true)) {
            return null;
        }

        return $binary;
    }
}
