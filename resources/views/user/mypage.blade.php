<x-app-layout>
    <x-page-decorations />
    <div class="grid grid-cols-1 md:grid-cols-[240px_1fr] gap-6 md:gap-20 px-4 md:px-6 pb-4">
        @include('user.sidebar')
        <div class="flex-1 p-4 md:p-10 max-w-full md:max-w-4xl">
            <div class="flex items-center justify-center gap-4 mt-6">
                <svg class="icon icon-paw w-8 h-8 text-[#F56B01]"><use href="/icons.svg#icon-paw"></use></svg>
                <h2 class="text-center font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">プロフィール基本情報</h2>
                <svg class="icon icon-paw w-8 h-8 text-[#F56B01]"><use href="/icons.svg#icon-paw"></use></svg>
            </div>
            <div class="flex justify-center gap-2 mt-3">
                <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
                <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
            </div>
            @include('user.profile')
            <section id="index">
                <div class="flex items-center justify-center gap-4 mt-12">
                    <svg class="icon icon-paw w-8 h-8 text-[#5293FF]"><use href="/icons.svg#icon-paw"></use></svg>
                    <h2 class="text-center font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">興味ありリスト一覧</h2>
                    <svg class="icon icon-paw w-8 h-8 text-[#5293FF]"><use href="/icons.svg#icon-paw"></use></svg>
                </div>
                <div class="flex justify-center gap-2 mt-3">
                    <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
                    <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
                </div>
                @include('user.index')
            </section>
            <section id="match">
                <div class="flex items-center justify-center gap-4 mt-12">
                    <svg class="icon icon-paw w-8 h-8 text-[#F56B01]"><use href="/icons.svg#icon-paw"></use></svg>
                    <h2 class="text-center font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">マッチした動物一覧</h2>
                    <svg class="icon icon-paw w-8 h-8 text-[#F56B01]"><use href="/icons.svg#icon-paw"></use></svg>
                </div>
                <div class="flex justify-center gap-2 mt-3">
                    <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
                    <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
                </div>
                @include('user.match')
            </section>
        </div>
    </div>
</x-app-layout>