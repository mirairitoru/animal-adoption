<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Models\AdoptionMatch;
use App\Models\Chat;
use App\Models\Message;
use App\Models\MessageRead;
use App\Models\Organization;
use App\Notifications\UserChatMessageNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrgChatController extends Controller
{
    public function index(Request $request)
    {
        $organization = Auth::guard('org')->user();
        $keyword = $request->input('q');

        $matches = $this->getMatches($organization, $keyword);

        return view('org.chat.index',[
            'matches' => $matches,
            'selectedMatch' => null,
            'messages' => collect(),
        ]);
    }

    public function show(AdoptionMatch $match)
    {

        $organization = Auth::guard('org')->user();

        abort_if(
            $match->animal->organization_id !== $organization->id,
            403
        );

        $chat = $match->chat;
        $messages = $chat
            ? $chat->messages()
                ->with('reads')
                ->orderBy('created_at', 'asc')
                ->get()
            : collect();

        foreach($messages as $message) {
            if($message->sender_type !== 'user') {
                continue;
            }

            MessageRead::firstOrCreate(
                [
                    'message_id' => $message->id,
                    'reader_type' => 'organization',
                    'reader_id' => $organization->id,
                ],
                [
                    'read_at' => now()
                ]
            );
        }

        // 既読をつけた後に取得する（開いたチャットの未読件数を残さないため）
        $matches = $this->getMatches($organization);

        return view('org.chat.index',[
            'matches' => $matches,
            'selectedMatch' => $match,
            'messages' => $messages,
        ]);
    }

    public function store(Request $request, AdoptionMatch $match)
    {

        abort_if($match->animal->organization_id !== Auth::guard('org')->id(), 403);

        $request->validate([
            'message' => ['required', 'string' ,'max:9999'],
        ]);

        $chat = $match->chat()->firstOrCreate([], ['status' => 'active']);

        Message::create([
            'chat_id' => $chat->id,
            'sender_type' => 'organization',
            'sender_id' => Auth::guard('org')->id(),
            'message' => $request->message,
        ]);

        // ユーザーへのお知らせ：チャットメッセージ
        // 同じチャットの未読のお知らせは最新の1件にまとめる
        $user = $match->user;

        $user->unreadNotifications()
            ->where('type', UserChatMessageNotification::class)
            ->get()
            ->filter(fn ($notification) => ($notification->data['match_id'] ?? null) === $match->id)
            ->each->delete();

        $user->notify(new UserChatMessageNotification($match, $request->message));

        return redirect()->route('org.chat.show', $match);
    }

    // チャット一覧に表示するマッチを、未読件数つきで取得する
    private function getMatches(Organization $organization, ?string $keyword = null)
    {
        return AdoptionMatch::with([
            'user.image',
            'animal',
            'chat.messages.reads',
        ])
        ->whereHas('animal', function($query) use ($organization) {
            $query->where('organization_id', $organization->id);
        })
        ->when($keyword, function ($query) use ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->whereHas('animal', function ($animal) use ($keyword) {
                    $animal->where('animal_name', 'like', "%{$keyword}%");
                })

                // ユーザー名ニックネーム
                ->orWhereHas('user', function ($user) use ($keyword) {
                    $user->where('user_name', 'like', "%{$keyword}%")
                        ->orWhere('nickname', 'like', "%{$keyword}%");
                });
            });
        })
        ->latest()
        ->get()
        ->each(function ($match) use ($organization) {
            $match->unread_count = $match->unreadCountFor('organization', $organization->id);
        });
    }
}
