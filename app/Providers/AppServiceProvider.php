<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // ヘッダー：お知らせ（保護団体・ユーザーの最近の通知）
        view()->composer('layouts.header', function ($view) {
            $headerNotifications = collect();
            $headerUnreadCount = 0;

            $notifiable = Auth::guard('org')->user() ?? Auth::guard('web')->user();

            if($notifiable) {
                $headerNotifications = $notifiable->notifications()->latest()->take(5)->get();
                $headerUnreadCount = $notifiable->unreadNotifications()->count();
            }

            $view->with(compact('headerNotifications', 'headerUnreadCount'));
        });

        view()->composer('*', function ($view) {
            if(Auth::guard('org')->check()) {
                $organizationId = Auth::guard('org')->id();

                $myChatIds = \App\Models\Chat::whereHas('match.animal', function($q) use ($organizationId) {
                    $q->where('organization_id', $organizationId);
                })->pluck('id');

                $totalUnread = \App\Models\Message::whereIn('chat_id', $myChatIds)
                    ->where('sender_type', 'user')
                    ->whereDoesntHave('reads', function($q) use ($organizationId) {
                        $q->where('reader_type', 'organization')
                        ->where('reader_id', $organizationId);
                    })
                    ->count();
                return $view->with('totalUnread', $totalUnread);
            }

            if(Auth::guard('web')->check()) {
                $userId = Auth::guard('web')->id();

                $myChatIds = \App\Models\Chat::whereHas('match', function($q) use ($userId) {
                    $q->where('user_id', $userId);
                })->pluck('id');

                $totalUnread = \App\Models\Message::whereIn('chat_id', $myChatIds)
                    ->where('sender_type', 'organization')
                    ->whereDoesntHave('reads', function($q) use ($userId) {
                        $q->where('reader_type', 'user')
                        ->where('reader_id', $userId);
                    })
                    ->count();
                return $view->with('totalUnread', $totalUnread);
            }
        });
    }
}
