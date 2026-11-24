<x-app-layout>
    <x-page-decorations />

    <div class="px-4 md:px-10 py-12">
        @include('pages.partials.heading', ['sub' => 'About', 'title' => 'このサービスについて'])

        <div class="max-w-4xl mx-auto mt-10 space-y-8">
            <section class="bg-white rounded-2xl shadow-md p-6 md:p-10 text-center">
                <p class="font-maru text-xl md:text-2xl font-bold text-[#5B3A1E] leading-relaxed">
                    あなたの<span class="text-[#F5A04A]">小さな一歩</span>が、<br class="md:hidden">一匹の動物の運命を変える。
                </p>
                <p class="mt-6 leading-loose text-gray-700">
                    「未来のペット」は、保護団体で新しい家族を待つ犬や猫と、<br class="hidden md:block">
                    里親を希望する方をつなぐマッチングサービスです。<br class="hidden md:block">
                    人に寄り添い、心を通わせる——そんな新しい家族との出会いを、ここから。
                </p>
            </section>

            <div class="grid md:grid-cols-2 gap-6">
                <section class="bg-white rounded-2xl shadow-md p-6 border-t-4 border-[#5293FF]">
                    <h3 class="font-bold text-lg text-[#5293FF]">里親を希望する方へ</h3>
                    <ul class="mt-4 space-y-2 text-gray-700 leading-relaxed list-disc pl-5">
                        <li>名前・種類・年齢・性別・性格から動物を探せます</li>
                        <li>気になる子には「興味あり」で保護団体に気持ちを伝えられます</li>
                        <li>マッチ後はチャットで保護団体と直接やりとりできます</li>
                    </ul>
                </section>
                <section class="bg-white rounded-2xl shadow-md p-6 border-t-4 border-[#F56B01]">
                    <h3 class="font-bold text-lg text-[#F56B01]">保護団体の方へ</h3>
                    <ul class="mt-4 space-y-2 text-gray-700 leading-relaxed list-disc pl-5">
                        <li>保護動物を写真付きで登録し、里親を募集できます</li>
                        <li>「興味あり」を受けた方のプロフィールを確認してマッチできます</li>
                        <li>チャットで面談や譲渡の調整を進め、譲渡完了まで管理できます</li>
                    </ul>
                </section>
            </div>

            <div class="text-center">
                <a href="{{ route('flow') }}" class="inline-block px-8 py-3 rounded-full bg-[#5293FF] hover:bg-[#F56B01] text-white font-bold hover:opacity-90 transition">
                    利用の流れを見る
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
