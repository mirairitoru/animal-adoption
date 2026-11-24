<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * お気に入り（ユーザー）
 * 「興味あり」(Favorite) とは別機能。
 */
class Bookmark extends Model
{
    protected $fillable = [
        'user_id',
        'animal_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function animal()
    {
        return $this->belongsTo(Animal::class);
    }
}
