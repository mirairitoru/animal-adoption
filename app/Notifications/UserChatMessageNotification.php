<?php

namespace App\Notifications;

use App\Models\AdoptionMatch;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * ユーザー向け：保護団体からチャットメッセージが届いた
 */
class UserChatMessageNotification extends Notification
{
    use Queueable;

    public function __construct(
        public AdoptionMatch $match,
        public string $body
    ){}

    public function via(object $notifiable)
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable)
    {
        $animal = $this->match->animal;

        return [
            'type' => 'chat',
            'title' => 'チャットメッセージ',
            'message' => "{$animal->organization->org_name}（{$animal->animal_name}）：" . Str::limit($this->body, 60),
            'animal_id' => $animal->id,
            'match_id' => $this->match->id,
            'url' => route('user.chat.show', $this->match, absolute: false), // ドメインを含めないパスで保存する（/org/favorite など）
        ];
    }
}
