{{-- スマホメニュー：お知らせ（最近の通知）保護団体・ユーザー共通。押すとメニュー内で開く --}}
        <li x-data="{ open: false }">
            {{-- お知らせ（最近の通知）：押すとメニュー内で開く --}}
            <button type="button" @click="open = !open" :aria-expanded="open.toString()"
                class="w-full flex items-center gap-2 text-gray-900 hover:text-[#5293FF]"
                :class="open ? 'text-[#5293FF]' : ''">
                <svg class="icon icon-bullhorn w-6 h-6">
                    <use href="/icons.svg#icon-bullhorn"></use>
                </svg>
                お知らせ
                @if($headerUnreadCount > 0)
                    <span class="bg-red-500 text-white text-xs px-2 py-0.5 rounded-full">{{ $headerUnreadCount }}</span>
                @endif
                <span class="ml-auto text-sm transition-transform" :class="open ? 'rotate-180' : ''">▼</span>
            </button>

            <ul x-show="open" x-cloak x-transition class="mt-2 max-h-64 overflow-y-auto rounded-lg border">
                @forelse($headerNotifications as $notification)
                    <li class="border-b last:border-b-0">
                        <a href="{{ route('notifications.show', $notification->id) }}"
                            class="block px-3 py-2 hover:bg-orange-50 {{ is_null($notification->read_at) ? 'bg-blue-50' : '' }}">
                            <p class="text-sm font-semibold text-gray-900">
                                @include('layouts.partials.notification-icon')
                                {{ $notification->data['title'] }}
                                @if(is_null($notification->read_at))
                                    <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-red-500 text-white">未読</span>
                                @endif
                            </p>
                            <p class="text-xs text-gray-600 mt-1 leading-relaxed">{{ $notification->data['message'] }}</p>
                            <p class="text-[10px] text-gray-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                        </a>
                    </li>
                @empty
                    <li class="px-3 py-4 text-center text-sm text-gray-500">通知はありません</li>
                @endforelse
                <li>
                    <a href="{{ Auth::guard('org')->check() ? route('org.notifications.index') : route('user.notifications.index') }}" class="block text-center text-xs py-2 border-t text-[#5293FF] hover:underline">
                        {{ Auth::guard('org')->check() ? 'マイページで通知をすべて見る' : '通知をすべて見る' }}
                    </a>
                </li>
            </ul>
        </li>
