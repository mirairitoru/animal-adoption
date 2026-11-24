<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use Illuminate\Support\Facades\Auth;

/**
 * お気に入り（ユーザー）
 * 「興味あり」(FavoriteController) とは別機能。マッチングや保護団体への通知には影響しない。
 */
class BookmarkController extends Controller
{
    // お気に入り一覧
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::guard('web')->user();

        $bookmarks = $user->bookmarks()
            ->with([
                'animal.organization',
                'animal.images' => function ($q) {
                    $q->orderBy('sort_order');
                },
            ])
            ->latest()
            ->paginate(9);

        return view('user.bookmarks.index', compact('bookmarks'));
    }

    // お気に入りに追加
    public function store(Animal $animal)
    {
        /** @var \App\Models\User $user */
        $user = Auth::guard('web')->user();

        $user->bookmarks()->firstOrCreate([
            'animal_id' => $animal->id,
        ]);

        return back()->with('success', 'お気に入りに追加しました');
    }

    // お気に入りから外す
    public function destroy(Animal $animal)
    {
        /** @var \App\Models\User $user */
        $user = Auth::guard('web')->user();

        $user->bookmarks()
            ->where('animal_id', $animal->id)
            ->delete();

        return back()->with('success', 'お気に入りから外しました');
    }
}
