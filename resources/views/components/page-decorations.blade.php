{{--
    背景デコレーション（肉球・丸い円・草の葉）
    TOPページ（views/index）の検索欄と同じ配置・色・サイズ。
    main（ヘッダー〜フッター間）いっぱいに広がり、ページと一緒にスクロールする。
    コンテンツの背面（-z-10）に表示し、クリック等の操作には影響しない。
--}}
<div aria-hidden="true" class="full-bleed pointer-events-none absolute left-0 inset-y-0 -z-10 overflow-hidden">

    {{-- 肉球 --}}
    <svg class="hidden md:block absolute left-[12%] top-40 w-12 h-12 text-[#BFD9FF] rotate-12"><use href="/icons.svg#icon-paw"></use></svg>
    <svg class="hidden md:block absolute left-[6%] top-[60%] w-10 h-10 text-[#FFD9A8] -rotate-12"><use href="/icons.svg#icon-paw"></use></svg>
    <svg class="hidden md:block absolute right-[14%] top-28 w-12 h-12 text-[#FFD9A8] -rotate-12"><use href="/icons.svg#icon-paw"></use></svg>
    <svg class="hidden md:block absolute right-[12%] top-[70%] w-10 h-10 text-[#BFD9FF] rotate-12"><use href="/icons.svg#icon-paw"></use></svg>

    {{-- 丸い円 --}}
    <img src="/images/top/blob-orange.svg" class="hidden md:block absolute -left-24 top-1/3 w-64 opacity-50" alt="">
    <img src="/images/top/blob-blue.svg"   class="hidden md:block absolute -left-28 -bottom-24 w-80 opacity-70" alt="">
    <img src="/images/top/blob-blue.svg"   class="hidden md:block absolute -right-24 top-24 w-64 opacity-70" alt="">
    <img src="/images/top/blob-orange.svg" class="hidden md:block absolute -right-28 -bottom-28 w-80 opacity-70" alt="">

    {{-- 草の葉：フッターのすぐ上に生える --}}
    <img src="/images/top/leaf.svg" class="hidden md:block absolute left-[10%] -bottom-6 w-14" alt="">
    <img src="/images/top/leaf.svg" class="hidden md:block absolute right-[10%] -bottom-6 w-14 -scale-x-100" alt="">
</div>
