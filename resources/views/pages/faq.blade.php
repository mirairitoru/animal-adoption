@php
    $faqs = [
        ['q' => '利用に料金はかかりますか？', 'a' => 'サービスの利用は無料です。譲渡にかかる費用（医療費など）は保護団体ごとに異なるため、チャットで保護団体にご確認ください。'],
        ['q' => '「興味あり」を送ったらすぐに譲渡されますか？', 'a' => 'いいえ。「興味あり」は保護団体に気持ちを伝えるものです。保護団体がプロフィールを確認して承認するとマッチが成立し、その後チャットで面談などの相談を進めます。'],
        ['q' => '「興味あり」を取り消せますか？', 'a' => 'はい、マイページから取り消せます。'],
        ['q' => 'マッチ後に辞退することはできますか？', 'a' => 'はい、マイページからマッチを解除できます。解除すると、その動物は再び「募集中」に戻ります。'],
        ['q' => '同じ動物に複数の人が「興味あり」を送った場合は？', 'a' => '保護団体がそれぞれのプロフィールを確認し、1名とマッチします。マッチが成立すると、ほかの方の「興味あり」は終了となります。'],
        ['q' => '保護団体として動物を登録するには？', 'a' => '団体としてログインし、団体マイページの「保護動物登録」から写真や性格などを入力して登録できます。'],
        ['q' => '通知はどこで確認できますか？', 'a' => 'ヘッダーの「お知らせ」から最近の通知を確認できます。「通知をすべて見る」を押すと、これまでの通知を一覧でご覧いただけます。保護団体の方には興味あり・マッチ成立・譲渡完了、ユーザーの方にはマッチ成立・チャットメッセージ・譲渡完了・募集終了の通知が届きます。'],
        ['q' => '「お気に入り」と「興味あり」の違いは？', 'a' => '「お気に入り」は気になる動物を自分用に保存しておく機能で、保護団体には通知されません。「興味あり」は保護団体に里親希望の気持ちを伝える機能です。'],
    ];
@endphp
<x-app-layout>
    <x-page-decorations />

    <div class="px-4 md:px-10 py-12">
        @include('pages.partials.heading', ['sub' => 'FAQ', 'title' => 'よくある質問'])

        <div class="max-w-3xl mx-auto mt-10 space-y-4">
            @foreach($faqs as $faq)
                <details class="group bg-white rounded-2xl shadow-md overflow-hidden">
                    <summary class="flex items-center gap-3 px-5 md:px-6 py-4 cursor-pointer list-none hover:bg-orange-50 transition">
                        <span class="shrink-0 w-8 h-8 rounded-full bg-[#5293FF] text-white font-bold flex items-center justify-center">Q</span>
                        <span class="font-bold text-[#5B3A1E] flex-1">{{ $faq['q'] }}</span>
                        <span class="text-gray-400 transition-transform group-open:rotate-180">▼</span>
                    </summary>
                    <div class="flex gap-3 px-5 md:px-6 pb-5 pt-1">
                        <span class="shrink-0 w-8 h-8 rounded-full bg-[#F56B01] text-white font-bold flex items-center justify-center">A</span>
                        <p class="text-gray-700 leading-relaxed pt-1">{{ $faq['a'] }}</p>
                    </div>
                </details>
            @endforeach
        </div>
    </div>
</x-app-layout>
