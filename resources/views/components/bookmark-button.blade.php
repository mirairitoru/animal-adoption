{{--
    お気に入りボタン
    ユーザー：押すたびに追加 / 解除を切り替える（「興味あり」とは別機能）
    保護団体：「興味あり」と同じく押せない（利用不可）

    @include('components.bookmark-button')                     … 文字付きのボタン
    @include('components.bookmark-button', ['overlay' => true]) … 画像の右上に重ねる丸いハートボタン
--}}
@php
    $overlay = $overlay ?? false;
    $label = $animal->isBookmarked ? 'お気に入りから外す' : 'お気に入りに追加';
@endphp

@if($overlay)
    {{-- 画像の右上に重ねる丸いボタン（親要素に relative が必要） --}}
    <div class="absolute top-2 right-2 z-10">
        @auth('org')
            <button type="button" disabled title="保護団体はお気に入りを利用できません" aria-label="お気に入り(利用不可)"
                class="w-10 h-10 rounded-full flex items-center justify-center bg-gray-500/90 text-white shadow-md cursor-not-allowed">
                <svg class="icon icon-heart w-5 h-5"><use href="/icons.svg#icon-heart"></use></svg>
            </button>
        @endauth
        @auth('web')
            <form method="POST" action="{{ $animal->isBookmarked ? route('bookmarks.destroy', $animal->id) : route('bookmarks.store', $animal->id) }}">
                @csrf
                @if($animal->isBookmarked)
                    @method('DELETE')
                @endif
                <button type="submit" title="{{ $label }}" aria-label="{{ $label }}"
                    class="w-10 h-10 rounded-full flex items-center justify-center shadow-md transition hover:scale-110
                        {{ $animal->isBookmarked ? 'bg-[#F56B01] text-white' : 'bg-white/90 text-[#F56B01]' }}">
                    <svg class="icon icon-heart w-5 h-5"><use href="/icons.svg#icon-heart"></use></svg>
                </button>
            </form>
        @endauth
    </div>
@else
    @auth('org')
        <button type="button" disabled title="保護団体はお気に入りを利用できません"
            class="inline-flex items-center gap-1 px-3 py-1 rounded-full border border-gray-500 bg-gray-500 text-white text-sm cursor-not-allowed">
            <svg class="icon icon-heart w-4 h-4"><use href="/icons.svg#icon-heart"></use></svg>
            お気に入り(利用不可)
        </button>
    @endauth
    @auth('web')
        @if($animal->isBookmarked)
            <form method="POST" action="{{ route('bookmarks.destroy', $animal->id) }}">
                @csrf
                @method('DELETE')
                <button type="submit" title="お気に入りから外す"
                    class="inline-flex items-center gap-1 px-3 py-1 rounded-full border border-[#F56B01] bg-[#F56B01] text-white text-sm hover:opacity-80 transition">
                    <svg class="icon icon-heart w-4 h-4"><use href="/icons.svg#icon-heart"></use></svg>
                    お気に入り済み
                </button>
            </form>
        @else
            <form method="POST" action="{{ route('bookmarks.store', $animal->id) }}">
                @csrf
                <button type="submit" title="お気に入りに追加"
                    class="inline-flex items-center gap-1 px-3 py-1 rounded-full border border-[#F56B01] text-[#F56B01] bg-white text-sm hover:bg-orange-50 transition">
                    <svg class="icon icon-heart w-4 h-4"><use href="/icons.svg#icon-heart"></use></svg>
                    お気に入り
                </button>
            </form>
        @endif
    @endauth
@endif
