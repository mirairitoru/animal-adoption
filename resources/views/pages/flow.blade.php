@php
    $steps = [
        ['title' => '会員登録・ログイン', 'body' => '里親希望の方はユーザーとして、保護団体の方は団体として登録・ログインします。'],
        ['title' => '動物を探す', 'body' => 'TOPページの「動物検索」で、名前・種類・年齢・性別・性格から新しい家族を探します。'],
        ['title' => '「興味あり」を送る', 'body' => '気になる動物の詳細から「興味あり」を押すと、保護団体に通知が届きます。'],
        ['title' => '保護団体が確認・マッチ', 'body' => '保護団体がプロフィールを確認し、承認するとマッチが成立します。'],
        ['title' => 'チャットで相談', 'body' => 'マッチ後はチャットで、面談の日程や飼育環境などを相談します。'],
        ['title' => '譲渡準備 → 譲渡完了', 'body' => '保護団体がステータスを「譲渡準備中」から「譲渡完了」に更新して、新しい家族の誕生です。'],
    ];
@endphp
<x-app-layout>
    <x-page-decorations />

    <div class="px-4 md:px-10 py-12">
        @include('pages.partials.heading', ['sub' => 'Flow', 'title' => '利用の流れ'])

        <ol class="max-w-3xl mx-auto mt-10 space-y-6">
            @foreach($steps as $i => $step)
                <li class="relative flex gap-4 md:gap-6 bg-white rounded-2xl shadow-md p-5 md:p-6">
                    <span class="shrink-0 w-12 h-12 rounded-full flex items-center justify-center font-bold text-white text-lg
                        {{ $i % 2 === 0 ? 'bg-[#5293FF]' : 'bg-[#F56B01]' }}">
                        {{ $i + 1 }}
                    </span>
                    <div>
                        <h3 class="font-bold text-lg text-[#5B3A1E]">{{ $step['title'] }}</h3>
                        <p class="mt-1 text-gray-700 leading-relaxed">{{ $step['body'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        <div class="text-center mt-10">
            <a href="{{ route('faq') }}" class="inline-block px-8 py-3 rounded-full bg-[#5293FF] hover:bg-[#F56B01] text-white font-bold hover:opacity-90 transition">
                よくある質問を見る
            </a>
        </div>
    </div>
</x-app-layout>
