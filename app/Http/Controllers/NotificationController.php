<?php

namespace App\Http\Controllers;

use App\Models\AdoptionMatch;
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

        // 移動先はパス部分だけを使う（ドメインは今開いているサイトのものになる）
        // ※ 以前の通知やコマンドで作った通知には http://localhost:8000/... のように
        //   ドメイン付きで保存されているものがあり、そのままだと別のポートや別のサイトへ飛んでしまうため
        $url = $notification->data['url'] ?? '/';
        $path = (parse_url($url, PHP_URL_PATH) ?: '/') . (($query = parse_url($url, PHP_URL_QUERY)) ? '?' . $query : '');

        return redirect('/' . ltrim($path, '/'));
    }

    // ユーザーの通知一覧
    public function index()
    {
        $notifications = Auth::guard('web')->user()->notifications()->latest()->paginate(10);

        return view('notifications.index', ['notifications' => $notifications, 'sidebar' => 'user.sidebar']);
    }

    // 保護団体の通知一覧（ユーザーと同じ画面を使う）
    public function orgIndex()
    {
        $notifications = Auth::guard('org')->user()->notifications()->latest()->paginate(10);

        return view('notifications.index', ['notifications' => $notifications, 'sidebar' => 'org.sidebar']);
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
