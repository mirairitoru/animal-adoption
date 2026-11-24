{{-- 通知の種類ごとのアイコン（保護団体・ユーザー共通） --}}
@switch($notification->data['type'] ?? null)
    @case('favorite')<span class="text-red-400">❤</span>@break
    @case('match')<span class="text-yellow-400">❤</span>@break
    @case('complete')<span>🐶</span>@break
    @case('chat')<span>💬</span>@break
    @case('closed')<span>📭</span>@break
@endswitch
