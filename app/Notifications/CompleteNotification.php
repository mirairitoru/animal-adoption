<?php

namespace App\Notifications;

use App\Models\AdoptionMatch;
use App\Models\Animal;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CompleteNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public User $user,
        public Animal $animal,
        public AdoptionMatch $match,
    ){}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toDatabase(object $notifiable)
    {
        return [
            'type' => 'complete',
            'title' => '譲渡完了',
            'message' => "「{$this->animal->animal_name}」を{$this->user->nickname}さんへ譲渡しました。",
            'animal_id' => $this->animal->id,
            'user_id' => $this->user->id,
            'match_id' => $this->match->id,
            'url' => route('org.chat.show', $this->match ,absolute: false), // ドメインを含めないパスで保存する（/org/favorite など）
        ];
    }
}
