<x-app-layout>
    {{-- 背景デコレーション（肉球・丸い円・草の葉） --}}
    <x-page-decorations />

    <div class="flex">
        @include('org.sidebar')
        <div class="flex-1 p-10 max-w-4xl mx-auto">
            <section id="index" class="mb-8">
                @include('org.index')
            </section>
            <section id="animal.index">
                <div class="flex items-center justify-center gap-4">
                    <svg class="icon icon-paw w-8 h-8 text-[#5293FF]"><use href="/icons.svg#icon-paw"></use></svg>
                    <h2 class="text-center font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">保護動物一覧</h2>
                    <svg class="icon icon-paw w-8 h-8 text-[#5293FF]"><use href="/icons.svg#icon-paw"></use></svg>
                </div>
                <div class="flex justify-center gap-2 mt-3">
                    <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
                    <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
                </div>
                @include('org.animals.index')
            </section>
            <div class="flex items-center justify-center gap-4 mt-6">
                <svg class="icon icon-paw w-8 h-8 text-[#F56B01]"><use href="/icons.svg#icon-paw"></use></svg>
                <h2 class="text-center font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">保護団体詳細情報</h2>
                <svg class="icon icon-paw w-8 h-8 text-[#F56B01]"><use href="/icons.svg#icon-paw"></use></svg>
            </div>
            <div class="flex justify-center gap-2 mt-3">
                <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
                <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
            </div>
            @include('org.profile')
        </div>
    </div>
</x-app-layout>