{{-- 案内ページ共通の見出し --}}
<div class="text-center font-maru">
    <p class="text-sm md:text-base text-[#5B3A1E] tracking-wider">{{ $sub }}</p>
    <div class="flex items-center justify-center gap-4 mt-3">
        <svg class="icon icon-paw w-8 h-8 text-[#F5A04A]"><use href="/icons.svg#icon-paw"></use></svg>
        <h2 class="font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">{{ $title }}</h2>
        <svg class="icon icon-paw w-8 h-8 text-[#F5A04A]"><use href="/icons.svg#icon-paw"></use></svg>
    </div>
    <div class="flex justify-center gap-2 mt-3">
        <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
        <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
    </div>
</div>
