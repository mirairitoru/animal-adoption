<x-app-layout>
    {{-- ===== ヒーロー（画面幅いっぱい） ===== --}}
    <section class="full-bleed relative overflow-hidden bg-gradient-to-r from-[#FFF4E6] via-[#FFF8EF] to-[#FFF1E0]">

        {{-- 左側の装飾：背景のブロブ・葉・足あと --}}
        <img src="/images/top/blob-blue.svg" class="pointer-events-none hidden md:block absolute -left-24 -top-24 w-80 opacity-80" alt="">
        <img src="/images/top/blob-orange.svg" class="pointer-events-none hidden md:block absolute -left-20 -bottom-28 w-72 opacity-80" alt="">
        <img src="/images/top/heart-line.svg" class="pointer-events-none hidden md:block absolute left-10 bottom-10 w-40" alt="">
        <img src="/images/top/leaf.svg" class="pointer-events-none hidden md:block absolute left-60 bottom-0 w-12" alt="">
        {{-- 右側の装飾：背景のブロブ・葉・足あと --}}
        <img src="/images/top/blob-orange.svg" class="pointer-events-none hidden md:block absolute -right-24 -top-24 w-80 opacity-80" alt="">
        <img src="/images/top/blob-blue.svg" class="pointer-events-none hidden md:block absolute -right-24 -bottom-24 w-72 opacity-80" alt="">
        <img src="/images/top/leaf.svg" class="pointer-events-none hidden md:block absolute right-60 bottom-0 w-10" alt="">

        <div class="relative max-w-7xl mx-auto flex flex-col md:flex-row items-stretch min-h-[420px]">

            {{-- 左：キャッチコピー --}}
            <div class="relative z-10 md:w-1/2 flex items-center justify-center px-6 md:px-8 py-12 text-center font-maru">
                <div>
                    {{-- サブキャッチ --}}
                    <p class="text-sm md:text-base text-[#F5A04A] font-bold tracking-wider mb-4">
                        <span class="inline-block -rotate-12 mr-2">＼</span>
                        新たな出会いが見つかるきっかけ
                        <span class="inline-block rotate-12 ml-2">／</span>
                    </p>

                    {{-- メインキャッチ --}}
                    <h1 class="text-2xl md:text-3xl lg:text-[2.6rem] font-bold leading-snug lg:leading-[1.5] text-[#5B3A1E]">
                        あなたの<span class="text-[#F5A04A]">小さな一歩</span>が、<br>
                        一匹の動物の運命を変える。
                    </h1>

                    {{-- 説明 --}}
                    <p class="mt-6 text-sm md:text-base leading-loose tracking-wider text-[#5B3A1E]/80">
                        人に寄り添い、心を通わせる。<br>
                        そんな新しい家族との出会いを、ここから。
                    </p>

                    {{-- 締めのコピー --}}
                    <p class="mt-5 flex items-center justify-center gap-2 text-base md:text-lg font-bold text-[#5B3A1E]">
                        <svg class="icon icon-paw w-6 h-6 text-[#F5A04A]">
                            <use href="/icons.svg#icon-paw"></use>
                        </svg>
                        あなたの行動した勇気が、未来を変える。
                    </p>
                </div>
            </div>

            {{-- 右：犬猫画像（左端をふんわりフェード） --}}
            <div class="relative md:w-1/2 min-h-[300px]">
                <img
                    src="/images/dog-cat_image.png"
                    class="hero-photo absolute inset-0 w-full h-full object-cover object-[60%_center]"
                    alt="寄り添う子犬と子猫"
                >

                {{-- 手書き風メッセージ --}}
                <div class="hidden lg:block absolute right-6 top-10 -rotate-12 font-hand text-xl leading-relaxed text-[#5B3A1E]/80">
                    ずっと一緒に<br>
                    <span class="ml-4">いたいから…</span>
                    <svg class="w-28 h-6 mt-1 text-[#5B3A1E]/70" viewBox="0 0 120 24" fill="none">
                        <path d="M2 18c30 4 60 2 86-8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <path d="M100 6c-2-4-8-2-6 2 1 3 6 5 6 5s5-3 5-6c0-4-5-4-5-1z" fill="currentColor"/>
                    </svg>
                </div>
            </div>
        </div>

        {{-- 下端のゆるいカーブ --}}
        <img src="/images/top/wave.svg" class="absolute bottom-0 left-0 w-full h-8 md:h-12" alt="">
    </section>

    {{-- ===== 動物検索 ===== --}}
    <section class="full-bleed relative overflow-hidden pt-8 pb-16">

        {{-- 装飾：足あと・ブロブ・葉 --}}
        <svg class="pointer-events-none hidden md:block absolute left-[12%] top-40 w-12 h-12 text-[#BFD9FF] rotate-12"><use href="/icons.svg#icon-paw"></use></svg>
        <svg class="pointer-events-none hidden md:block absolute left-[6%] top-[60%] w-10 h-10 text-[#FFD9A8] -rotate-12"><use href="/icons.svg#icon-paw"></use></svg>
        <svg class="pointer-events-none hidden md:block absolute right-[14%] top-28 w-12 h-12 text-[#FFD9A8] -rotate-12"><use href="/icons.svg#icon-paw"></use></svg>
        <svg class="pointer-events-none hidden md:block absolute right-[12%] top-[70%] w-10 h-10 text-[#BFD9FF] rotate-12"><use href="/icons.svg#icon-paw"></use></svg>
        <img src="/images/top/blob-orange.svg" class="pointer-events-none hidden md:block absolute -left-24 top-1/3 w-64 opacity-50" alt="">
        <img src="/images/top/blob-blue.svg" class="pointer-events-none hidden md:block absolute -left-28 -bottom-24 w-80 opacity-70" alt="">
        <img src="/images/top/blob-blue.svg" class="pointer-events-none hidden md:block absolute -right-24 top-24 w-64 opacity-70" alt="">
        <img src="/images/top/blob-orange.svg" class="pointer-events-none hidden md:block absolute -right-28 -bottom-28 w-80 opacity-70" alt="">
        <img src="/images/top/leaf.svg" class="pointer-events-none hidden md:block absolute left-[10%] -bottom-6 w-14" alt="">
        <img src="/images/top/leaf.svg" class="pointer-events-none hidden md:block absolute right-[10%] -bottom-6 w-14 -scale-x-100" alt="">

        <div class="relative max-w-7xl mx-auto px-4">
            {{-- 見出し --}}
            <div class="text-center font-maru">
                <p class="flex items-center justify-center gap-3 text-sm md:text-base text-[#5B3A1E] tracking-wider">
                    <svg class="icon icon-paw w-6 h-6 text-[#F5A04A] -rotate-12"><use href="/icons.svg#icon-paw"></use></svg>
                    新しい家族、かけがえのないパートナーを見つけよう
                    <svg class="icon icon-paw w-6 h-6 text-[#F5A04A] rotate-12"><use href="/icons.svg#icon-paw"></use></svg>
                </p>
                <div class="flex items-center justify-center gap-4 mt-3">
                    <svg class="icon icon-paw w-8 h-8 text-[#F5A04A]"><use href="/icons.svg#icon-paw"></use></svg>
                    <h2 class="font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">動物検索</h2>
                    <svg class="icon icon-paw w-8 h-8 text-[#F5A04A]"><use href="/icons.svg#icon-paw"></use></svg>
                </div>
                <div class="flex justify-center gap-2 mt-3">
                    <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
                    <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
                </div>
            </div>

            <div class="mt-8 max-w-5xl mx-auto">
                @include('components.search')
            </div>
        </div>

        {{-- ===== 動物一覧 ===== --}}
        <div class="text-center font-maru my-10">
            <div class="flex items-center justify-center gap-4">
                <svg class="icon icon-paw w-8 h-8 text-[#5293FF]"><use href="/icons.svg#icon-paw"></use></svg>
                <h2 class="font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">動物一覧</h2>
                <svg class="icon icon-paw w-8 h-8 text-[#5293FF]"><use href="/icons.svg#icon-paw"></use></svg>
            </div>
            <div class="flex justify-center gap-2 mt-3">
                <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
                <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
            </div>
        </div>

        <div class="md:max-w-5xl max-w-lg mx-auto">
            @include('org.animals.show')
        </div>
    </section>
</x-app-layout>
