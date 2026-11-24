<x-app-layout>
    {{-- 背景デコレーション（肉球・丸い円・草の葉） --}}
    <x-page-decorations />

    <div class="flex">
        @include('org.sidebar')
        <div class="flex-1 px-10 py-10">
            <div class="flex items-center justify-center gap-4 mt-3">
                <svg class="icon icon-paw w-8 h-8 text-[#F5A04A]"><use href="/icons.svg#icon-paw"></use></svg>
                <h2 class="font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">チャット一覧</h2>
                <svg class="icon icon-paw w-8 h-8 text-[#F5A04A]"><use href="/icons.svg#icon-paw"></use></svg>
            </div>
            <div class="flex justify-center gap-2 mt-3">
                <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
                <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
            </div>
            <div class="border bg-gradient-to-r from-blue-100 to-orange-100 rounded-lg shadow-md mt-6 p-6 max-w-4xl mx-auto">
                <div class="bg-white border border-black p-3 lg:p-6 flex flex-col lg:flex-row min-h-[700px]">
                    <div class="hidden lg:flex w-full">
                        @include('org.chat.chat-list')
                        @include('org.chat.show')
                    </div>
                    <div class="lg:hidden">
                        @if(request()->routeIs('org.chat.index'))
                            @include('org.chat.chat-list')
                        @else
                            @include('org.chat.show')
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>