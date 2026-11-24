<header class="bg-white border-b border-gray-100">
    <nav class="flex items-center max-w-7xl mx-auto px-4 md:px-8 h-20">
        <div>
            @include('auth.partials.logo', ['route' => 'animals', 'colorType' => 'header', 'withIcon' => true])
        </div>

        <!-- PC用ナビ -->
        <div class="hidden md:flex items-stretch h-full ml-auto gap-2 font-bold text-base">
            <a href="{{ route('animals') }}"
                class="flex items-center gap-2 px-6 border-b-[3px] transition {{ request()->routeIs('animals')
                ? 'text-[#5293FF] border-[#5293FF]'
                : 'text-gray-800 border-transparent hover:text-[#5293FF]' }}">
                <svg class="icon icon-home w-6 h-6">
                    <use href="/icons.svg#icon-home"></use>
                </svg>
                TOP
            </a>

            @auth('web')
                <a href="{{ route('user.mypage') }}"
                    class="flex items-center gap-2 px-6 border-b-[3px] transition {{ request()->routeIs('user.mypage')
                    ? 'text-[#5293FF] border-[#5293FF]'
                    : 'text-gray-800 border-transparent hover:text-[#5293FF]' }}">
                    <svg class="icon icon-user1 w-6 h-6">
                        <use href="/icons.svg#icon-user1"></use>
                    </svg>
                    マイページ
                </a>

                {{-- お気に入り（「興味あり」とは別） --}}
                <a href="{{ route('bookmarks.index') }}"
                    class="flex items-center gap-2 px-4 lg:px-6 border-b-[3px] transition {{ request()->routeIs('bookmarks.*')
                    ? 'text-[#5293FF] border-[#5293FF]'
                    : 'text-gray-800 border-transparent hover:text-[#5293FF]' }}">
                    <svg class="icon icon-heart w-6 h-6 text-[#F56B01]">
                        <use href="/icons.svg#icon-heart"></use>
                    </svg>
                    <span class="hidden lg:inline">お気に入り</span>
                </a>

                {{-- お知らせ（最近の通知） --}}
                @include('layouts.partials.header-notifications')
            @endauth

            @auth('org')
                <a href="{{ route('org.mypage') }}"
                    class="flex items-center gap-2 px-6 border-b-[3px] transition {{ request()->routeIs('org.mypage')
                    ? 'text-[#5293FF] border-[#5293FF]'
                    : 'text-gray-800 border-transparent hover:text-[#5293FF]' }}">
                    <svg class="icon icon-user1 w-6 h-6">
                        <use href="/icons.svg#icon-user1"></use>
                    </svg>
                    マイページ
                </a>

                {{-- お知らせ（最近の通知） --}}
                @include('layouts.partials.header-notifications')
            @endauth

        </div>

        <!-- ハンバーガー（未読の通知があれば赤い点を表示） -->
        <button id="menu-btn" class="relative md:hidden text-3xl focus:outline-none ml-auto hover:text-[#5293FF]">
            ☰
            @if($headerUnreadCount > 0)
                <span class="absolute top-0 -right-1 w-3 h-3 rounded-full bg-red-500 border-2 border-white"></span>
            @endif
        </button>
    </nav>
</header>

<!-- オーバーレイ -->
<div id="overlay" class="fixed inset-0 bg-black bg-opacity-40 hidden z-40"></div>

<!-- モバイルメニュー（左画面外からスライドイン） -->
<nav id="mobile-menu" class="fixed top-0 right-0 w-64 max-h-full overflow-y-auto bg-white border-4 border-blue-500 p-6  pl-4
        transform translate-x-full transition-transform duration-300 md:hidden z-50 shadow-xl rounded-xl">

    <h2 class="text-lg font-semibold text-blue-600 mb-4">メニュー</h2>

    <ul class="space-y-4 text-gray-700 mb-10">
        <li>
            <a href="{{ route('animals') }}"
                class="{{ request()->routeIs('animals')
                ? 'text-[#5293FF]'
                : 'text-gray-900 hover:text-[#5293FF] hover:underline' }}">
                <div class="flex items-center gap-2">
                    <svg class="icon icon-home w-6 h-6">
                        <use href="/icons.svg#icon-home"></use>
                    </svg>
                    TOP
                </div>
            </a>
        </li>

        @auth('web')
        <li>
            <a href="{{ route('user.mypage') }}"
                class="{{ request()->routeIs('user.mypage')
                ? 'text-[#5293FF]'
                : 'text-gray-900 hover:text-[#5293FF] hover:underline'}}">
                <div class="flex items-center gap-2">
                    <svg class="icon icon-user1 w-6 h-6">
                        <use href="/icons.svg#icon-user1"></use>
                    </svg>
                    マイページ
                </div>
            </a>
        </li>
        <li>
            <a href="{{ route('bookmarks.index') }}"
                class="{{ request()->routeIs('bookmarks.*')
                ? 'text-[#5293FF]'
                : 'text-gray-900 hover:text-[#5293FF] hover:underline'}}">
                <div class="flex items-center gap-2">
                    <svg class="icon icon-heart w-6 h-6 text-[#F56B01]">
                        <use href="/icons.svg#icon-heart"></use>
                    </svg>
                    お気に入り
                </div>
            </a>
        </li>
        @include('layouts.partials.mobile-notifications')
        @endauth

        @auth('org')
        <li>
            <a href="{{ route('user.mypage') }}"
                class="{{ request()->routeIs('user.mypage')
                ? 'text-[#5293FF]'
                : 'text-gray-900 hover:text-[#5293FF] hover:underline'}}">
                <div class="flex items-center gap-2">
                    <svg class="icon icon-user1 w-6 h-6">
                        <use href="/icons.svg#icon-user1"></use>
                    </svg>
                    マイページ
                </div>
            </a>
        </li>
        @include('layouts.partials.mobile-notifications')
        @endauth

    </ul>
    @auth('web')
        @include('user.sidebar-menu')
    @endauth
    @auth('org')
        @include('org.sidebar-menu')
    @endauth
</nav>