<div class="text-center my-6">
    <a href="{{ route('org.animals.create') }}"
        class="px-6 py-2 font-bold hover:underline hover:text-white bg-blue-50 hover:bg-[#F56B01] rounded-lg shadow-md">
        【＋新しい動物を登録】
    </a>
</div>
<div class="bg-gradient-to-r from-orange-100 to-blue-100 p-6 rounded-lg shadow-md min-h-[550px]">
    <div class="bg-white border border-black p-6 rounded-lg min-h-[500px]">
        <div class="hidden md:block">
            <table class="w-full text-center">
                <thead>
                    <tr>
                        <th class="border border-black h-14">NO</th>
                        <th class="border border-black h-14">名前</th>
                        <th class="border border-black h-14">種類</th>
                        <th class="border border-black h-14">年齢</th>
                        <th class="border border-black h-14">性別</th>
                        <th class="border border-black h-14">ステータス</th>
                        <th class="border border-black h-14">操作</th>
                    </tr>
                </thead>
                <tbody class="min-h-[400px]">
                    @if($animals->isEmpty())
                        <tr>
                            <td colspan="7" class="border border-black p-4">
                                <x-empty-animals>
                                    <x-slot:title>登録している動物は<span class="text-[#F5A04A]">まだいません</span></x-slot:title>
                                    新しい家族を待っている子を登録して、<br>
                                    素敵な出会いのきっかけをつくりましょう。
                                    <x-slot:action>
                                        <a href="{{ route('org.animals.create') }}"
                                            class="inline-block px-6 py-2 rounded-full bg-[#F56B01] text-white font-bold hover:opacity-90 transition">
                                            ＋ 新しい動物を登録
                                        </a>
                                    </x-slot:action>
                                </x-empty-animals>
                            </td>
                        </tr>
                    @else
                        @foreach ($animals as $index => $animal)
                            <tr>
                                <td class="border border-black h-14">{{ $animals->firstItem() + $index }}</td>
                                <td class="border border-black h-14">{{ $animal->animal_name }}</td>
                                <td class="border border-black h-14">{{ $animal->species }}</td>
                                <td class="border border-black h-14">{{ $animal->age_label }}{{ $animal->age_sub }}</td>
                                <td class="border border-black h-14">{{ $animal->sex }}</td>
                                <td class="border border-black h-14">{{ $animal->adoption_status }}</td>
                                <td class="border border-black h-14 space-x-2">
                                    <div class="grid grid-cols-1 gap-4 py-2 lg:flex lg:space-x-4 lg:justify-center">
                                        @include('components.modal-button')
                                        <a href="{{ route('org.animals.edit', $animal->id) }}" class="hover:underline hover:text-blue-600">編集</a>
                                        <x-delete-animal-button :animal="$animal" />
                                    </div>
                                </td>
                            </tr>      
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
        {{-- カード表示(スマホ対応) --}}
        <div class="space-y-4 md:hidden">
            @forelse($animals as $animal)
                <div class="border rounded-lg shadow p-6">
                    <div class="flex justify-center items-center">
                        <h2 class="text-sm font-semibold text-blue-600">
                            {{ $animal->adoption_status }}
                        </h2>
                    </div>

                    <div class="grid grid-cols-2 gap-y-2 mt-4 text-sm">
                        <div>
                            <span class="font-semibold">名前:</span>
                            {{ $animal->animal_name }}
                        </div>
                        <div>
                            <span class="font-semibold">種類:</span>
                            {{ $animal->species }}
                        </div>
                        <div>
                            <span class="font-semibold">年齢:</span>
                            {{ $animal->age_label }}{{ $animal->age_sub }}
                        </div>
                        <div>
                            <span class="font-semibold">性別:</span>
                            {{ $animal->sex }}
                        </div>
                    </div>

                    <div class="flex justify-end gap-5 mt-5">
                        @include('components.modal-button')

                        <a href="{{ route('org.animals.edit', $animal->id) }}" class="hover:underline hover:text-blue-600">
                            編集
                        </a>

                        <x-delete-animal-button :animal="$animal" class="" />
                    </div>
                </div>
            @empty
                <x-empty-animals>
                    <x-slot:title>登録している動物は<span class="text-[#F5A04A]">まだいません</span></x-slot:title>
                    新しい家族を待っている子を登録して、<br>
                    素敵な出会いのきっかけをつくりましょう。
                    <x-slot:action>
                        <a href="{{ route('org.animals.create') }}"
                            class="inline-block px-6 py-2 rounded-full bg-[#F56B01] text-white font-bold hover:opacity-90 transition">
                            ＋ 新しい動物を登録
                        </a>
                    </x-slot:action>
                </x-empty-animals>
            @endforelse
        </div>

        <div class="flex mt-4 justify-center">
            {{ $animals->links() }}
        </div>
    </div>
</div>
@include('components.modal')