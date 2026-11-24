<x-app-layout>
    <x-page-decorations />
    <div class="flex">
        @include('user.sidebar')
        <div class="flex-1 px-4 md:px-10 py-10">
            <div class="flex items-center justify-center gap-4 mt-6">
                <svg class="icon icon-heart w-8 h-8 text-[#F56B01]"><use href="/icons.svg#icon-heart"></use></svg>
                <h2 class="text-center font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">お気に入り</h2>
                <svg class="icon icon-heart w-8 h-8 text-[#F56B01]"><use href="/icons.svg#icon-heart"></use></svg>
            </div>
            <div class="flex justify-center gap-2 mt-3">
                <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
                <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
            </div>

            <div class="border bg-gradient-to-r from-orange-100 to-blue-100 rounded-lg shadow-md mt-6 p-4 md:p-6 max-w-4xl mx-auto">
                <div class="bg-white border border-black p-4 lg:p-6 rounded min-h-[400px]">
                    @if($bookmarks->isEmpty())
                        <p class="text-center text-gray-600 py-20 leading-loose">
                            お気に入りに登録した動物はまだいません。<br>
                            動物一覧や詳細画面の「お気に入り」ボタンから追加できます。
                        </p>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                            @foreach($bookmarks as $bookmark)
                                @php
                                    $animal = $bookmark->animal;
                                    $animal->isBookmarked = true;
                                    $topImage = $animal->images->first();
                                @endphp
                                <div class="border rounded-lg shadow-sm overflow-hidden flex flex-col">
                                    @if($topImage)
                                        <img src="{{ asset('storage/' . $topImage->path) }}" alt="{{ $animal->animal_name }}" class="w-full h-40 object-cover">
                                    @else
                                        <div class="bg-gray-200 h-40 flex items-center justify-center">画像なし</div>
                                    @endif
                                    <div class="p-4 space-y-2 flex-1 flex flex-col">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="font-bold text-lg">{{ $animal->animal_name }}</p>
                                            <span class="text-xs px-2 py-1 rounded-full whitespace-nowrap
                                                {{ $animal->adoption_status === '募集中' ? 'bg-blue-100 text-[#5293FF]' : 'bg-gray-200 text-gray-600' }}">
                                                {{ $animal->adoption_status }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-gray-600">
                                            {{ $animal->species }} / {{ $animal->age_label }}{{ $animal->age_sub }} / {{ $animal->sex }}
                                        </p>
                                        <p class="text-sm text-gray-600">{{ $animal->organization->org_name }}</p>
                                        <div class="mt-auto pt-2 flex flex-wrap items-center justify-between gap-2">
                                            @include('components.modal-button')
                                            @include('components.bookmark-button')
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-6 flex justify-center">
                            {{ $bookmarks->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @include('components.modal')
</x-app-layout>
