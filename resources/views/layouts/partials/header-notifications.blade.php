{{--
    ヘッダー：お知らせ（最近の通知）保護団体・ユーザー共通
    最近の通知をドロップダウンで開いて確認できる。項目を押すと既読になり、該当ページへ移動する。
    データは AppServiceProvider の view composer（layouts.header）から渡される。
--}}
@php
    $allNotificationsUrl = Auth::guard('org')->check() ? route('org.mypage') : route('user.notifications.index');
    $allNotificationsLabel = Auth::guard('org')->check() ? 'マイページで通知をすべて見る' : '通知をすべて見る';
@endphp
<div x-data="{ open: false }" class="relative flex items-stretch h-full" @keydown.escape.window="open = false">
    <button type="button" @click="open = !open" :aria-expanded="open.toString()"
        class="flex items-center gap-2 px-4 lg:px-6 border-b-[3px] border-transparent text-gray-800 hover:text-[#5293FF] transition"
        :class="open ? 'text-[#5293FF] border-[#5293FF]' : ''">
        <span class="relative">
            <svg class="icon icon-bullhorn w-6 h-6">
                <use href="/icons.svg#icon-bullhorn"></use>
            </svg>
            @if($headerUnreadCount > 0)
                <span class="absolute -top-2 -right-3 min-w-[1.25rem] h-5 px-1 rounded-full bg-red-500 text-white text-xs leading-5 text-center">
                    {{ $headerUnreadCount }}
                </span>
            @endif
        </span>
        <span class="hidden lg:inline">お知らせ</span>
    </button>

    <div x-show="open" x-cloak x-transition @click.outside="open = false"
        class="absolute right-0 top-full mt-2 w-[22rem] max-w-[90vw] bg-white rounded-xl shadow-xl border z-50 overflow-hidden font-normal">
        <div class="flex items-center justify-between px-4 py-3 border-b bg-gradient-to-r from-blue-50 to-orange-50">
            <p class="font-bold text-[#5B3A1E]">最近の通知</p>
            @if($headerUnreadCount > 0)
                <span class="text-xs text-red-500">未読 {{ $headerUnreadCount }}件</span>
            @endif
        </div>

        <ul class="max-h-96 overflow-y-auto">
            @forelse($headerNotifications as $notification)
                <li class="border-b last:border-b-0">
                    <a href="{{ route('notifications.show', $notification->id) }}"
                        class="block px-4 py-3 hover:bg-orange-50 transition {{ is_null($notification->read_at) ? 'bg-blue-50' : '' }}">
                        <div class="flex items-center gap-2">
                            @include('layouts.partials.notification-icon')
                            <p class="font-semibold text-sm text-gray-900">{{ $notification->data['title'] }}</p>
                            @if(is_null($notification->read_at))
                                <span class="ml-auto text-[10px] px-1.5 py-0.5 rounded-full bg-red-500 text-white">未読</span>
                            @endif
                        </div>
                        <p class="text-sm text-gray-600 mt-1 leading-relaxed">{{ $notification->data['message'] }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                    </a>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-gray-500 text-sm">通知はありません</li>
            @endforelse
        </ul>

        <a href="{{ $allNotificationsUrl }}" class="block text-center text-sm py-3 border-t text-[#5293FF] hover:underline">
            {{ $allNotificationsLabel }}
        </a>
    </div>
</div>
