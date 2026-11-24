<footer class="relative bg-[#AFC7D8]">

    <div class="relative max-w-7xl mx-auto px-6 pt-10 pb-6">
        <div class="flex justify-center mb-6">
            @include('auth.partials.logo', ['route' => 'home', 'colorType' => 'footer'])
        </div>

        {{-- リンク --}}
        <nav class="flex flex-wrap justify-center gap-3 md:gap-6 font-bold text-base">
            <a href="{{ route('about') }}"
                class="px-5 py-2 rounded-full transition {{ request()->routeIs('about')
                ? 'bg-white text-[#5293FF] shadow-sm'
                : 'text-[#5B3A1E] hover:bg-white/70 hover:text-[#5293FF]' }}">
                このサービスについて
            </a>
            <a href="{{ route('flow') }}"
                class="px-5 py-2 rounded-full transition {{ request()->routeIs('flow')
                ? 'bg-white text-[#5293FF] shadow-sm'
                : 'text-[#5B3A1E] hover:bg-white/70 hover:text-[#5293FF]' }}">
                利用の流れ
            </a>
            <a href="{{ route('faq') }}"
                class="px-5 py-2 rounded-full transition {{ request()->routeIs('faq')
                ? 'bg-white text-[#5293FF] shadow-sm'
                : 'text-[#5B3A1E] hover:bg-white/70 hover:text-[#5293FF]' }}">
                よくある質問
            </a>
            <button type="button" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                class="px-5 py-2 rounded-full transition text-[#5B3A1E] hover:bg-white/70 hover:text-[#F56B01]">
                ページ上部へ戻る ▲
            </button>
        </nav>

        <div class="flex items-center justify-center gap-2 mt-4 text-xs md:text-sm text-[#5B3A1E]/70">
            <svg class="icon icon-paw w-4 h-4 text-[#F5A04A]"><use href="/icons.svg#icon-paw"></use></svg>
            ©Copyright 保護動物犬猫 マッチング未来のペット
        </div>
    </div>
</footer>
