<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password = null;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_name' => fake('ja_JP')->name(),
            'nickname' => fake('ja_JP')->randomElement([
                'しんちゃん',
                'こうちゃん',
                'たけちゃん',
                'ゆうちゃん',
                'けんちゃん',
                'ゆみちゃん',
            ]),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'user_age' => fake()->numberBetween(18, 70),
            'residence_area' => fake()->randomElement([
                '東京都',
                '神奈川県',
                '千葉県',
                '埼玉県',
            ]),
            'animal_care_experience' => fake()->randomElement([
                'なし',
                '1年未満',
                '1~3年',
                '3年以上',
            ]),
            'animal_care_details' => fake('ja_JP')->randomElement([
                '実家で犬を飼っていた経験があります。', 
                '以前、猫を飼っていた経験があります。',
                'ペットを飼った経験はありませんが、動物が大好きです。',
                '犬と暮らした経験があり、基本的なお世話はできます。',
                '猫を飼っていた経験があり、日常のお世話には慣れています。',
                '保護動物を家族として迎えたいと考えています。',
            ]),
            'self_introduction' => fake('ja_JP')->randomElement([
                '動物が大好きで、家族の一員として大切に育てたいと思っています。',
                'これまで動物と暮らした経験があり、安心して暮らせる環境を用意したいです。',
                '保護動物について家族と相談しながら、責任を持ってお迎えしたいと考えています。',
                '動物との暮らしを通して、楽しく穏やかな時間を過ごしたいと思っています。',
                '最後まで責任を持ってお世話をし、大切な家族として迎えたいです。',
            ]),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
