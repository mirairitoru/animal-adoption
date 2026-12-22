{{-- ダッシュボード：4項目をカードで横並び（スマホは2列） --}}
@php
    $stats = [
        ['label' => '登録動物数', 'value' => $total . '匹', 'icon' => 'icon-paw',        'bg' => 'bg-[#5293FF]', 'text' => 'text-gray-800'],
        ['label' => '募集中',     'value' => $available,    'icon' => 'icon-bullhorn',   'bg' => 'bg-[#F56B01]', 'text' => 'text-gray-800'],
        ['label' => 'マッチ中',   'value' => $matching,     'icon' => 'icon-handshake-o','bg' => 'bg-[#5293FF]', 'text' => 'text-gray-800'],
        ['label' => '譲渡完了',   'value' => $adopted,      'icon' => 'icon-check',      'bg' => 'bg-[#F56B01]', 'text' => 'text-green-600'],
    ];
@endphp
<div class="rounded-2xl p-6 md:p-8 shadow-lg bg-white">
    <h2 class="text-2xl md:text-3xl font-bold text-center mb-6 text-blue-500">
        ダッシュボード
    </h2>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @foreach($stats as $stat)
            <div class="flex flex-col items-center gap-2 rounded-xl border bg-gradient-to-b from-blue-50 to-orange-50 py-4">
                <svg class="icon {{ $stat['icon'] }} w-10 h-10 text-white rounded-full {{ $stat['bg'] }} p-2">
                    <use href="/icons.svg#{{ $stat['icon'] }}"></use>
                </svg>
                <span class="text-sm md:text-base text-gray-600">{{ $stat['label'] }}</span>
                <span class="text-2xl font-bold {{ $stat['text'] }}">{{ $stat['value'] }}</span>
            </div>
        @endforeach
    </div>
</div>
