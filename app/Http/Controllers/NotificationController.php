<?php

namespace App\Http\Controllers;

use App\Models\AdoptionMatch;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function read(DatabaseNotification $notification)
    {
        $this->authorizeOwner($notification);

        $notification->markAsRead();

        return back();
    }

    // 通知を開く（既読にして該当ページへ移動）保護団体・ユーザー共通
    public function show(DatabaseNotification $notification)
    {
        $this->authorizeOwner($notification);

        // リンク先のマッチがキャンセル等で削除されている場合は、通知を消して元の画面に戻す（404 防止）
        $matchId = $notification->data['match_id'] ?? null;

        if($matchId && !AdoptionMatch::whereKey($matchId)->exists()) {
            $notification->delete();

            return back()->with('error', 'このお知らせの内容はキャンセルされたため、表示できません。');
        }

        $notification->markAsRead();
        return redirect($notification->data['url']);
    }

    // ユーザーの通知一覧
    public function index()
    {
        $user = Auth::guard('web')->user();

        $notifications = $user->notifications()->latest()->paginate(10);

        return view('user.notifications.index', compact('notifications'));
    }

    // ログイン中の団体 / ユーザー本人の通知か確認
    private function authorizeOwner(DatabaseNotification $notification): void
    {
        $owner = Auth::guard('org')->user() ?? Auth::guard('web')->user();

        abort_unless(
            $owner
                && $notification->notifiable_type === $owner->getMorphClass()
                && (int) $notification->notifiable_id === (int) $owner->getKey(),
            403
        );
    }
}
