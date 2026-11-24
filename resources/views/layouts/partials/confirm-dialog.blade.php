{{--
    確認ポップアップ（ログアウト・削除など共通）
    $dispatch('confirm-action', { form, message, note, confirmText, tone }) で開き、確定ボタンでフォームを送信する。
    tone: 'danger'（削除など・赤） / それ以外（オレンジ）
--}}
<div x-data="{ open: false, form: null, message: '', note: '', confirmText: 'OK', tone: '' }"
    @confirm-action.window="
        form = $event.detail.form;
        message = $event.detail.message ?? '本当に実行しますか？';
        note = $event.detail.note ?? '';
        confirmText = $event.detail.confirmText ?? 'OK';
        tone = $event.detail.tone ?? '';
        open = true"
    @keydown.escape.window="open = false"
    x-show="open" x-cloak
    class="fixed inset-0 z-[70] flex items-center justify-center p-4"
    role="dialog" aria-modal="true" aria-labelledby="confirm-dialog-title">

    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-black/40" @click="open = false"></div>

    <div x-show="open" x-transition
        class="relative w-full max-w-sm bg-white rounded-2xl shadow-2xl p-6 text-center">
        <svg class="icon icon-paw w-10 h-10 mx-auto" :class="tone === 'danger' ? 'text-red-400' : 'text-[#F5A04A]'"><use href="/icons.svg#icon-paw"></use></svg>
        <p id="confirm-dialog-title" class="mt-3 font-bold text-lg text-[#5B3A1E]" x-text="message"></p>
        <p x-show="note" class="mt-2 text-sm text-gray-500" x-text="note"></p>
        <div class="mt-6 flex justify-center gap-3">
            <button type="button" @click="open = false"
                class="px-6 py-2 rounded-full border border-gray-300 text-gray-700 hover:bg-gray-50 transition">
                キャンセル
            </button>
            <button type="button" @click="form && form.submit()"
                class="px-6 py-2 rounded-full text-white font-bold hover:opacity-90 transition"
                :class="tone === 'danger' ? 'bg-red-500' : 'bg-[#F56B01]'"
                x-text="confirmText">
            </button>
        </div>
    </div>
</div>
