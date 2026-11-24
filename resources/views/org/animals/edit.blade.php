<x-app-layout>
    {{-- 背景デコレーション（肉球・丸い円・草の葉） --}}
    <x-page-decorations />

    <div class="flex">
        @include('org.sidebar')
        <div class="flex-1 p-10">
            <div class="flex items-center justify-center gap-4 mt-3">
                <svg class="icon icon-paw w-8 h-8 text-[#5293FF]"><use href="/icons.svg#icon-paw"></use></svg>
                <h2 class="font-bold text-3xl md:text-4xl text-[#5B3A1E] tracking-wider">保護動物編集画面</h2>
                <svg class="icon icon-paw w-8 h-8 text-[#5293FF]"><use href="/icons.svg#icon-paw"></use></svg>
            </div>
            <div class="flex justify-center gap-2 mt-3">
                <span class="w-8 h-1 rounded-full bg-[#5293FF]"></span>
                <span class="w-8 h-1 rounded-full bg-[#F56B01]"></span>
            </div>
            <div class="border bg-gradient-to-r from-orange-100 to-blue-100 rounded-lg shadow-md mt-6 p-6 max-w-3xl mx-auto">
                <div class="bg-white border border-black px-6 py-6 rounded-md">
                    <x-animal-form
                        :action="route('org.animals.update', $animal->id)"
                        method="PUT"
                        :animal="$animal"
                        buttonText="更新"
                    />
                </div>
            </div>
        </div>
    </div>
</x-app-layout>