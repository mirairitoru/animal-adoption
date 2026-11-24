@props(['route' => 'home', 'colorType' => 'header'])

{{-- @if(!empty($withIcon)) --}}
    {{-- ヘッダー用：アイコン付きロゴ --}}
    <a href="{{ route($route) }}" class="flex items-center gap-3">
        <img src="/images/top/logo-paw.svg" class="w-12 h-12 md:w-14 md:h-14" alt="未来のペット ロゴ">
        <div class="font-maru leading-tight">
            <p class="text-2xl md:text-3xl font-bold tracking-wider text-[#5293FF]">
                未来<span class="text-[#F5A04A]">の</span>ペット
            </p>
            <p class="text-xs md:text-sm tracking-widest text-gray-600">
                ― 保護動物犬猫マッチング ―
            </p>
        </div>
    </a>
{{-- @else --}}
{{-- <div class="relative w-[550px] h-full flex item-center"> --}}
    {{-- タイトル --}}
    {{-- <div class="ml-6">
        <h1 class="
            text-3xl
            tracking-wider
            leading-tight
        ">
            <a href="{{ route($route) }}">
                <span class="{{ $colorType === 'header' ? 'text-[#5293FF]' : 'text-white' }} block leading-tight">
                    未来のペット
                </span>
                <span class="{{ $colorType === 'header' ? 'text-[#000000]' : 'text-white' }} text-xl block leading-tight">
                    -保護動物犬・猫マッチング-
                </span>
            </a>
        </h1>
    </div> --}}
{{-- </div> --}}
{{-- @endif --}}
