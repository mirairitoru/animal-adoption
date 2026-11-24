<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Animal>
 */
class AnimalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'animal_name' => fake('ja_JP')->firstName(),
            'species' => fake()->randomElement([
                '犬',
                '猫',
                'その他',
            ]),
            'age' => fake()->randomElement([
                'growth',
                'youth',
                'adult',
                'senior',
            ]),
            'sex' => fake()->randomElement([
                'オス',
                'メス',
                'その他',
            ]),
            'personality' => fake()->randomElements([
                '穏やか',
                'おっとり',
                '人懐っこい',
                'マイペース',
                '食いしん坊',
                '甘えん坊',
                '好奇心旺盛',
                '臆病',
            ], fake()->numberBetween(1,8)),
            'health_status' => fake('ja_JP')->randomElement([
                '健康です。',
                '現在、健康状態に問題はありません。',
                '定期的に健康診断を受けています。',
                '良好です。元気に過ごしています。',
                '現在は健康で、食欲もあります。',
            ]),
            'comment' => fake('ja_JP')->randomElement([
                '人が大好きで、優しく接するとすぐに仲良くなってくれる子です。',
                '少し臆病なところがありますが、慣れると甘えてくれます。',
                '元気いっぱいで、遊ぶことが大好きな子です。',
                '落ち着いた性格で、ゆっくり過ごすことが好きです。',
                '好奇心旺盛で、周りのものに興味を持つ活発な子です。',
                '穏やかな性格で、安心できる環境ではのんびり過ごしています。',
                '人との触れ合いが好きで、優しく撫でてもらうと喜びます。',
            ]),
            'adoption_status' => '募集中',
            'organization_id' => Organization::factory(),
        ];
    }
}
