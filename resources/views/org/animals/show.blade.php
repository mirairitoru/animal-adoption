@if($animals->isEmpty())
    <x-empty-animals>
        <x-slot:title>まだ新しい<span class="text-[#F5A04A]">パートナー</span>が登録されていません</x-slot:title>
        これからあなたは、未来のペットと出会うきっかけの<span class="text-[#F5A04A] font-bold">第1歩</span>になるかもしれません。<br>
        素敵な家族との出会いが待っているかもしれませんね❤
    </x-empty-animals>
@else
    <div class="grid grid-cols-2 md:grid-cols-3 mx-auto gap-8">
        @foreach ($animals as $animal)
            @if($animal->adoption_status === '募集中')
                <div class="border border-black p-4 text-center shadow-lg rounded-lg bg-white">
                    {{-- 画像（右上にお気に入りボタンを重ねる） --}}
                    <div class="relative">
                        @if($animal->topImage())
                            <img src="{{ asset('storage/' .$animal->topImage()->path) }}" alt="イメージ" class="w-full h-40 object-cover rounded">
                        @else
                            <div class="bg-gray-200 h-40 flex items-center justify-center">
                                画像なし
                            </div>
                        @endif
                        @include('components.bookmark-button', ['overlay' => true])
                    </div>
                    <div class="mt-4 space-y-2">
                        <p class="grid grid-cols-3">
                            <span class="text-left">名前:</span>
                            <span class="text-center">
                                {{ $animal->animal_name }}
                            </span>
                        </p>
                        <p class="grid grid-cols-3">
                            <span class="text-left">種類:</span>
                            <span class="text-center">
                                {{ $animal->species }}
                            </span>
                        </p>
                        <p class="grid grid-cols-3">
                            <span class="text-left">年齢:</span>
                            <span class="text-center whitespace-nowrap">
                                {{ $animal->age_label }}{{ $animal->age_sub }}
                            </span>
                        </p>
                        <p class="grid grid-cols-3">
                            <span class="text-left">性別:</span>
                            <span class="text-center">
                                {{ $animal->sex }}
                            </span>
                        </p>
                        <div class="grid grid-cols-3 items-center mt-2">
                            <span class="text-left shrink-0">性格:</span>

                            @php
                                $personalities = collect($animal->personality)
                                    ->flatten()
                                    ->take(1);   
                            @endphp
                            {{-- 名前・種類などと同じ真ん中の列に中央揃え。文字数が多くても改行せず、左右均等にはみ出す --}}
                            <div class="flex justify-center gap-2">
                                @foreach ($personalities as $personality)
                                    <span class="shrink-0 border text-center border-black px-2 py-1 rounded-md whitespace-nowrap">
                                        {{ is_array($personality) ? implode(',', $personality) : $personality }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                        <div class="text-center justify-center py-2">
                            @include('components.modal-button')
                        </div>
                    </div>
                </div>
            @endif   
        @endforeach
    </div>
@endif

<div class="mt-6 mb-8 text-center flex justify-center">
    {{ $animals->links() }}
</div>
@include('components.modal')