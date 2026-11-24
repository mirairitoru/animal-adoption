{{--
    確認ポップアップ付きの送信ボタン（汎用）
    フォームの中に置く。押すと確認ポップアップ（layouts/partials/confirm-dialog）を開き、
    確定ボタンが押されたら、このボタンが入っているフォームを送信する。

    例）<x-confirm-submit-button message="本当にキャンセルしますか？" confirm-text="キャンセルする" class="...">キャンセル</x-confirm-submit-button>
--}}
@props([
    'message',
    'note' => '',
    'confirmText' => 'OK',
    'tone' => 'danger',
])

<button type="button" x-data
    @click="$dispatch('confirm-action', {
        form: $el.closest('form'),
        message: @js($message),
        note: @js($note),
        confirmText: @js($confirmText),
        tone: @js($tone),
    })"
    {{ $attributes }}>
    {{ $slot }}
</button>
