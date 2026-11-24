<x-app-layout>
    {{-- 背景デコレーション（肉球・丸い円・草の葉） --}}
    <x-page-decorations />

    <div class="flex">
        @include('org.sidebar')
        <div class="flex-1 px-10 py-10">
            <div class="flex items-center justify-center gap-4 mt-3">
                <svg class="icon icon-paw w-8 h-8 text-[#F5A04A]"><use href="/icons.svg#icon-paw"></use></svg>
                <h2 class="font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">マッチ管理</h2>
                <svg class="icon icon-paw w-8 h-8 text-[#F5A04A]"><use href="/icons.svg#icon-paw"></use></svg>
            </div>
            <div class="flex justify-center gap-2 mt-3">
                <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
                <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
            </div>
            <div class="border bg-gradient-to-r from-orange-100 to-blue-100 rounded-lg shadow-md mt-6 p-6 max-w-4xl mx-auto">
                <div class="bg-white border border-black p-4 lg:p-6 flex flex-col lg:flex-row gap-4 min-h-[700px] rounded">
                    @include('org.partials.favorite-animal-list')
                    <div class="w-full lg:w-2/3 px-4">
                        @include('org.partials.favorite-content')
                    </div>
                    @include('org.partials.match-success-modal')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>