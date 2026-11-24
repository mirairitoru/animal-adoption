{{--
    動物が1匹もいない時のメッセージ（TOP画面と同じテイスト）
    スロット $title：見出し / スロット：説明文 / スロット $action（任意）：ボタン
--}}

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#FFF4E6] via-[#FFF8EF] to-[#FFF1E0] px-6 py-12 text-center font-maru']) }}>
    {{-- 装飾 --}}
    <img src="/images/top/blob-blue.svg" class="pointer-events-none absolute -left-16 -top-16 w-40 opacity-60" alt="">
    <img src="/images/top/blob-orange.svg" class="pointer-events-none absolute -right-14 -bottom-16 w-40 opacity-70" alt="">
    <img src="/images/top/leaf.svg" class="pointer-events-none hidden sm:block absolute left-8 bottom-0 w-8" alt="">
    <img src="/images/top/leaf.svg" class="pointer-events-none hidden sm:block absolute right-8 bottom-0 w-8 -scale-x-100" alt="">

    <div class="relative">
        <div class="flex items-center justify-center gap-3">
            <svg class="icon icon-paw w-7 h-7 text-[#F5A04A] -rotate-12"><use href="/icons.svg#icon-paw"></use></svg>
            <p class="text-xl md:text-2xl font-bold text-[#5B3A1E] tracking-wider">{{ $title }}</p>
            <svg class="icon icon-paw w-7 h-7 text-[#F5A04A] rotate-12"><use href="/icons.svg#icon-paw"></use></svg>
        </div>
        <div class="flex justify-center gap-2 mt-3">
            <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
            <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
        </div>
        <div class="mt-5 text-sm md:text-base leading-loose tracking-wider text-[#5B3A1E]/80">
            {{ $slot }}
        </div>
        @isset($action)
            <div class="mt-6">{{ $action }}</div>
        @endisset
    </div>
</div>
