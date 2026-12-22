<?php

namespace App\Notifications;

use App\Models\Animal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * ユーザー向け：「興味あり」を送った動物が、別の方とマッチして募集終了になった
 */
class UserFavoriteClosedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Animal $animal
    ){}

    public function via(object $notifiable)
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable)
    {
        return [
            'type' => 'closed',
            'title' => '募集終了',
            'message' => "「{$this->animal->animal_name}」は別の方とのマッチが成立したため、募集を終了しました。",
            'animal_id' => $this->animal->id,
            'url' => route('animals', absolute: false), // ドメインを含めないパスで保存する（/org/favorite など）
        ];
    }
}
