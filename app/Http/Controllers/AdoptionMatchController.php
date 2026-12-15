<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMatchStatusRequest;
use App\Models\AdoptionMatch;
use App\Models\Animal;
use App\Models\Chat;
use App\Models\Favorite;
use App\Notifications\CompleteNotification;
use App\Notifications\FavoriteNotification;
use App\Notifications\MatchNotification;
use App\Notifications\UserChatMessageNotification;
use App\Notifications\UserCompleteNotification;
use App\Notifications\UserFavoriteClosedNotification;
use App\Notifications\UserMatchNotification;
use App\Support\NotificationCleaner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdoptionMatchController extends Controller
{
    public function favoriteIndex(Request $request)
    {
        $orgUser = Auth::guard('org')->user();

        abort_unless($orgUser, 403);

        $animals = Animal::where(
            'organization_id',
            $orgUser->id
        )
        ->where('adoption_status', '募集中')
        ->with([
            'images' => function($q) {
                $q->orderBy('sort_order');
            }
        ])
        ->withCount([
            'favorites as favorites_count' => function($query) {
                $query->where('status', 'pending');
            }
        ])
        ->whereHas('favorites', function($query) {
            $query->where('status', 'pending');
        })
        ->get();

        if($animals->isEmpty()) {
            return view('org.favorite.index', [
                'animals' => $animals,
                'selectedAnimal' => null,
                'favoritedUsers' => collect(),
                'noAnimals' => true,
            ]);
        }

        if(!$request->animal_id) {
            return view('org.favorite.index', [
                'animals' => $animals,
                'selectedAnimal' => null,
                'favoritedUsers' => collect(),
                'noAnimals' => false,
            ]);
        }

        // 自分の団体の動物だけ（他団体の応募者情報を見せない）
        $selectedAnimal = Animal::where('organization_id', $orgUser->id)
            ->with([
                'images' => function($q) {
                    $q->orderBy('sort_order');
                }
            ])
            ->find($request->animal_id);

        $favoritedUsers = $selectedAnimal
            ? $selectedAnimal->favorites()
                ->where('status', 'pending')
                ->with([
                    'user.image'
                ])
                ->paginate(3)
            : collect();
        
        return view('org.favorite.index', compact(
            'animals',
            'selectedAnimal',
            'favoritedUsers'
        ));
    }

    public function matchIndex(Request $request)
    {
        /** @var \App\Models\User $user */
        $orgUser = Auth::guard('org')->user();

        abort_unless($orgUser, 403);
            // 自分の投稿した動物のみ
        $animals = Animal::where('organization_id', $orgUser->id)
            ->where('adoption_status', 'マッチ中')
            ->with([
                'matche',
                'images' => function($q) {
                    $q->orderBy('sort_order');
                }
            ])
            ->get();

        // マッチ中の動物が0匹
        if($animals->isEmpty()) {
            return view('org.match.index', [
                'animals' => $animals,
                'selectedAnimal' => null,
                'matchedUsers' => collect(),
                'noAnimals' => true,
            ]);
        }

        if(!$request->animal_id) {
            return view('org.match.index', [
                'animals' => $animals,
                'selectedAnimal' => null,
                'matchedUsers' => collect(),
                'noAnimals' => false,
            ]);
        }

        $selectedAnimal = Animal::where('organization_id', $orgUser->id)
            ->with([
                'matche.user',
                'matche.chat.messages',
                'images' => function($q) {
                    $q->orderBy('sort_order');
                }
            ])
            ->find($request->animal_id);

        $matchedUsers = $selectedAnimal?->matche ?? collect();

        // 進行状況
        $timelines = [];
        if($selectedAnimal) {
            foreach($matchedUsers as $match) {
                $timelines[] = [
                    'date' => $match->created_at,
                    'text' => 'マッチが成立しました',
                ];

                foreach($match->chat->messages as $message) {
                    $timelines[] = [
                        'date' => $message->created_at,
                        'text' => $message->sender_type === 'user'
                            ? $match->user->nickname . 'さんがチャットを送信しました'
                            : '保護団体がチャットを送信しました',
                    ];
                }

                if($match->status === '譲渡完了') {
                    $timelines[] = [
                        'date' => $match->updated_at,
                        'text' => '譲渡完了になりました',
                    ];
                }
            }
        }

        $timelines = collect($timelines)
            ->sortByDesc('date')
            ->values()
            ->all();

        return view('org.match.index', compact(
            'animals',
            'selectedAnimal',
            'matchedUsers',
            'timelines',
        ));
    }

    public function approve(Favorite $favorite)
    {

        abort_unless(
            $favorite->animal->organization_id === Auth::guard('org')->id(),
            403
        );

        // 【修正2】返事待ち（pending）の興味ありだけを承認できるようにする
        // （団体が古い画面を開いたままでも、ユーザーが取り消した興味ありを承認できないようにするため）
        if($favorite->status !== 'pending') {
            return back()->with('error', 'この興味ありは取り消し済み、または処理済みのため承認できません。');
        }

        DB::transaction(function () use($favorite) {

            $animal = $favorite->animal;

            if($animal->matche()->exists()) {
                abort(400, '既にマッチ済みです');
            }

            $favorite->update([
                'status' => 'matched',
            ]);

            $match = AdoptionMatch::create([
                'user_id' => $favorite->user_id,
                'animal_id' => $favorite->animal_id,
                'status' => '譲渡準備中',
            ]);

            Chat::create([
                'match_id' => $match->id,
                'status' => 'active',
            ]);

            $animal->update([
                'adoption_status' => 'マッチ中',
            ]);

            // 同じ動物に「興味あり」を送っていた他のユーザー（募集終了の通知用）
            $closedFavorites = Favorite::with('user')
                ->where('animal_id', $animal->id)
                ->where('id', '!=', $favorite->id)
                ->where('status', 'pending')
                ->get();

            // 返事待ちだった他の興味ありは「closed（マッチ成立により募集終了）」にする
            // ※ ユーザーが自分で取り消した「cancelled」と区別するため。
            //   マッチがキャンセルされたら closed だけを pending に戻す（destroy 参照）
            Favorite::where('animal_id', $animal->id)
                ->where('id', '!=', $favorite->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'closed',
                ]);

            $organization = $animal->organization;

            $organization->notify(
                new MatchNotification(
                    $favorite->user,
                    $animal
                )
            );

            // ユーザーへのお知らせ：マッチ成立
            $favorite->user->notify(new UserMatchNotification($match));

            // ユーザーへのお知らせ：募集終了（他の方とマッチ）
            foreach($closedFavorites as $closedFavorite) {
                $closedFavorite->user->notify(new UserFavoriteClosedNotification($animal));
            }
        });

        return back()->with('match_success', 'マッチ承認しました。');
    }

    public function updateStatus(UpdateMatchStatusRequest $request, AdoptionMatch $match)
    {

        abort_unless(
            $match->animal->organization_id === Auth::guard('org')->id(),
            403
        );

        $match->update([
            'status' => $request->validated('status'),
        ]);

        if($request->status === '譲渡完了') {

            $animal = $match->animal;

            if($animal) {
                $animal->update([
                    'adoption_status' => '譲渡完了'
                ]);

                $organization = $animal->organization;

                // 同じユーザー×同じ動物の「マッチ成立」「譲渡完了」は1件にまとめる
                // （マッチ成立の通知を譲渡完了の通知に置き換える。二重に完了にしても重複しない）
                NotificationCleaner::delete(
                    $organization,
                    [MatchNotification::class, CompleteNotification::class],
                    ['animal_id' => $animal->id, 'user_id' => $match->user_id]
                );
                NotificationCleaner::delete(
                    $match->user,
                    [UserMatchNotification::class, UserCompleteNotification::class],
                    ['match_id' => $match->id]
                );

                $organization->notify(
                    new CompleteNotification(
                        $match->user,
                        $animal,
                    )
                );

                // ユーザーへのお知らせ：譲渡完了
                $match->user->notify(new UserCompleteNotification($match));
            }
        } else {
            // 【修正3】「譲渡準備中」に戻したときは、動物も「マッチ中」に戻す
            // （マッチだけが戻り、動物が「譲渡完了」のまま残るのを防ぐため）
            $match->animal->update([
                'adoption_status' => 'マッチ中',
            ]);
        }

        return back()->with('success', '進行管理ステータスを更新しました。');
    }

    public function destroy(AdoptionMatch $match)
    {
        abort_unless($match->user_id === Auth::id(),403);

        // 【修正1】譲渡完了後のマッチはキャンセルできないようにする
        // （画面のボタンは非表示だが、直接リクエストを送られると譲渡済みの動物が「募集中」に戻ってしまうため）
        if($match->status === '譲渡完了') {
            return back()->with('error', '譲渡が完了しているため、マッチをキャンセルできません。');
        }

        $animal = $match->animal;

        DB::transaction(function () use ($match, $animal) {
            $favorite = Favorite::where('user_id', $match->user_id)
                ->where('animal_id', $match->animal_id)
                ->latest()
                ->first();

            if($favorite) {
                $favorite->update([
                    'status' => 'cancelled',
                ]);
            }

            // キャンセルされたマッチに関するお知らせを削除する
            // （残っているとリンク先のマッチ・チャットが無く 404 になるため）
            NotificationCleaner::delete(
                $animal->organization,
                [FavoriteNotification::class, MatchNotification::class, CompleteNotification::class],
                ['animal_id' => $animal->id, 'user_id' => $match->user_id]
            );
            NotificationCleaner::delete(
                $match->user,
                [UserMatchNotification::class, UserChatMessageNotification::class, UserCompleteNotification::class],
                ['match_id' => $match->id]
            );

            $match->delete();

            // マッチ成立で募集終了になっていた興味ありだけを返事待ちに戻す
            // （ユーザーが自分で取り消した cancelled はそのまま）
            $reopenedFavorites = Favorite::with('user')
                ->where('animal_id', $animal->id)
                ->where('status', 'closed')
                ->where('user_id', '!=', $match->user_id)
                ->get();

            Favorite::whereKey($reopenedFavorites->pluck('id'))
                ->update([
                    'status' => 'pending',
                ]);

            // 募集が再開されたので「募集終了」のお知らせも削除する
            foreach($reopenedFavorites as $reopened) {
                NotificationCleaner::delete(
                    $reopened->user,
                    [UserFavoriteClosedNotification::class],
                    ['animal_id' => $animal->id]
                );
            }

            $animal->update([
                'adoption_status' => '募集中',
            ]);
        });

        return back()->with('success', 'マッチをキャンセルしました。');
    }
}
