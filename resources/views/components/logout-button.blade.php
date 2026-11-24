{{--
    ログアウトボタン（保護団体・ユーザー共通）
    押すと確認ポップアップ（layouts/partials/confirm-dialog）を開き、「ログアウトする」で送信する。
--}}
@props(['action'])

<form method="POST" action="{{ $action }}" x-data>
    @csrf
    <button type="button"
        @click="$dispatch('confirm-action', { form: $el.closest('form'), message: '本当にログアウトしますか？', confirmText: 'ログアウトする' })"
        class="text-gray-700 hover:underline hover:text-[#F56B01]">
        ログアウト
    </button>
</form>
