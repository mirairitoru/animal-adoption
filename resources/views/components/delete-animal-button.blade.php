{{--
    保護動物の削除ボタン
    押すと確認ポップアップ（layouts/partials/confirm-dialog）を開き、「削除する」で送信する。
--}}
@props(['animal'])

<form action="{{ route('org.animals.destroy', $animal->id) }}" method="POST" {{ $attributes->merge(['class' => 'inline']) }} x-data>
    @csrf
    @method('DELETE')
    <button type="button"
        @click="$dispatch('confirm-action', {
            form: $el.closest('form'),
            message: @js('「' . $animal->animal_name . '」を本当に削除しますか？'),
            note: '削除すると元に戻せません。',
            confirmText: '削除する',
            tone: 'danger',
        })"
        class="hover:underline hover:text-red-500">
        削除
    </button>
</form>
