{{-- お知らせ（通知一覧）保護団体・ユーザー共通。$sidebar はコントローラーから渡す --}}
<x-app-layout>
    <x-page-decorations />
    <div class="flex">
        @include($sidebar)
        <div class="flex-1 px-4 md:px-10 py-10">
            <div class="flex items-center justify-center gap-4 mt-6">
                <svg class="icon icon-bullhorn w-8 h-8 text-[#F5A04A]"><use href="/icons.svg#icon-bullhorn"></use></svg>
                <h2 class="text-center font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">お知らせ</h2>
                <svg class="icon icon-bullhorn w-8 h-8 text-[#F5A04A] -scale-x-100"><use href="/icons.svg#icon-bullhorn"></use></svg>
            </div>
            <div class="flex justify-center gap-2 mt-3">
                <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
                <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
            </div>

            <div class="border bg-gradient-to-r from-blue-100 to-orange-100 rounded-lg shadow-md mt-6 p-4 md:p-6 max-w-4xl mx-auto">
                <div class="bg-white border border-black rounded min-h-[400px]">
                    <ul>
                        @forelse($notifications as $notification)
                            <li class="border-b last:border-b-0">
                                <a href="{{ route('notifications.show', $notification->id) }}"
                                    class="block px-4 md:px-6 py-4 hover:bg-orange-50 transition {{ is_null($notification->read_at) ? 'bg-blue-50' : '' }}">
                                    <div class="flex items-center gap-2">
                                        @include('layouts.partials.notification-icon')
                                        <p class="font-semibold text-gray-900">{{ $notification->data['title'] }}</p>
                                        @if(is_null($notification->read_at))
                                            <span class="text-xs px-2 py-0.5 rounded-full bg-red-500 text-white">未読</span>
                                        @endif
                                        <span class="ml-auto text-xs text-gray-400 whitespace-nowrap">{{ $notification->created_at->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-sm text-gray-600 mt-1 leading-relaxed">{{ $notification->data['message'] }}</p>
                                </a>
                            </li>
                        @empty
                            <li class="text-center text-gray-600 py-20">通知はありません</li>
                        @endforelse
                    </ul>
                </div>
                <div class="mt-6 flex justify-center">
                    {{ $notifications->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
