<?php

namespace App\Notifications;

use App\Models\AdoptionMatch;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * ユーザー向け：譲渡が完了した
 */
class UserCompleteNotification extends Notification
{
    use Queueable;

    public function __construct(
        public AdoptionMatch $match
    ){}

    public function via(object $notifiable)
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable)
    {
        $animal = $this->match->animal;

        return [
            'type' => 'complete',
            'title' => '譲渡完了',
            'message' => "「{$animal->animal_name}」の譲渡が完了しました。新しい家族としてよろしくお願いします。",
            'animal_id' => $animal->id,
            'match_id' => $this->match->id,
            'url' => route('user.chat.show', $this->match ,absolute: false), // ドメインを含めないパスで保存する（/org/favorite など）
        ];
    }
}
