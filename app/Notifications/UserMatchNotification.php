<?php

namespace App\Notifications;

use App\Models\AdoptionMatch;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * ユーザー向け：「興味あり」が保護団体に承認され、マッチが成立した
 */
class UserMatchNotification extends Notification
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
            'type' => 'match',
            'title' => 'マッチ成立',
            'message' => "{$animal->organization->org_name}が「{$animal->animal_name}」の興味ありを承認しました。チャットで相談を始めましょう。",
            'animal_id' => $animal->id,
            'match_id' => $this->match->id,
            'url' => route('user.chat.show', $this->match, absolute: false), // ドメインを含めないパスで保存する（/org/favorite など）
        ];
    }
}
