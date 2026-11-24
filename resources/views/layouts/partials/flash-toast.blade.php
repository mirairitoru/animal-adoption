{{--
    完了・エラーメッセージのポップアップ（session の success / error）
    画面上部に表示し、数秒後に自動で消える。✕で閉じることもできる。
--}}
@foreach(['success', 'error'] as $flashType)
    @if(session($flashType))
        <div x-data="{ show: false }"
            x-init="$nextTick(() => show = true); setTimeout(() => show = false, 3500)"
            x-show="show" x-cloak
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-4"
            class="fixed top-6 left-1/2 -translate-x-1/2 z-[60] w-[calc(100%-2rem)] max-w-md"
            role="{{ $flashType === 'error' ? 'alert' : 'status' }}">
            <div class="flex items-center gap-3 px-5 py-4 rounded-2xl shadow-xl bg-white border-l-8
                {{ $flashType === 'error' ? 'border-red-500' : 'border-[#5293FF]' }}">
                <span class="shrink-0 w-8 h-8 rounded-full flex items-center justify-center text-white font-bold
                    {{ $flashType === 'error' ? 'bg-red-500' : 'bg-[#5293FF]' }}">
                    {{ $flashType === 'error' ? '!' : '✓' }}
                </span>
                <p class="flex-1 text-gray-800 font-medium">{{ session($flashType) }}</p>
                <button type="button" @click="show = false" class="text-gray-400 hover:text-gray-600" aria-label="閉じる">✕</button>
            </div>
        </div>
    @endif
@endforeach
