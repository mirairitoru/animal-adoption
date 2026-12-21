<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class AdoptionMatch extends Model
{
    use HasFactory;
    
    protected $table = 'matches';

    protected $fillable = [
        'animal_id',
        'user_id',
        'status',
    ];
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function animal()
    {
        return $this->belongsTo(Animal::class);
    }

    public function chat()
    {
        return $this->hasOne(Chat::class,'match_id');
    }

    // 指定した相手（user / organization）から見た未読メッセージ数
    public function unreadCountFor(string $readerType, int $readerId): int
    {
        if(!$this->chat) {
            return 0;
        }

        return $this->chat->messages
            ->where('sender_type', '!=', $readerType)
            ->filter(function ($message) use ($readerType, $readerId) {
                return $message->reads
                    ->where('reader_type', $readerType)
                    ->where('reader_id', $readerId)
                    ->isEmpty();
            })
            ->count();
    }
}
