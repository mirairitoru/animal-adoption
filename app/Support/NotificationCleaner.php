<?php

namespace App\Support;

/**
 * データベース通知の削除ヘルパー
 *
 * notifications.data は text 型（JSON文字列）のため、DBの種類に依存しないよう
 * PHP側で data の中身を見て絞り込む。
 */
class NotificationCleaner
{
    /**
     * $notifiable の通知のうち、通知クラスが $types のいずれかで、
     * data の値が $conditions（例: ['animal_id' => 1, 'user_id' => 2]）にすべて一致するものを削除する
     *
     * @param  array<int, class-string>  $types
     * @param  array<string, int|string>  $conditions
     */
    public static function delete(?object $notifiable, array $types, array $conditions): void
    {
        if(!$notifiable) {
            return;
        }

        $ids = $notifiable->notifications()
            ->whereIn('type', $types)
            ->get()
            ->filter(function ($notification) use ($conditions) {
                foreach($conditions as $key => $value) {
                    if((string) ($notification->data[$key] ?? '') !== (string) $value) {
                        return false;
                    }
                }

                return true;
            })
            ->pluck('id');

        if($ids->isNotEmpty()) {
            $notifiable->notifications()->whereKey($ids)->delete();
        }
    }
}
