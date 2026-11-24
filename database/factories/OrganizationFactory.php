<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    protected static ?string $password = null;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'org_name' => fake()->company() . '保護団体',
            'contact_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'location' => fake()->randomElement([
                '東京都',
                '神奈川県',
                '千葉県',
                '埼玉県',
            ]),
            'activity_description' => fake('ja_JP')->randomElement([
                '犬や猫の保護活動と里親探しを行っています。',
                '地域の保護動物を中心に譲渡活動を行っています。',
                '保護動物の健康管理と新しい家族探しを行っています。',
                '動物たちが安心して暮らせる場所を提供しています。',
                '保護された動物たちの生活を支援しています。',
            ]),
            'adoption_summary' => fake('ja_JP')->randomElement([
                '保護した動物たちの新しい家族を探しています。',
                '一匹でも多くの動物が幸せに暮らせるよう活動しています。',
                '保護動物の里親募集や譲渡活動を行っています。',
                '動物たちが安心して暮らせる環境を目指しています。',
                '保護した動物の健康管理と里親探しを行っています。',
            ]),
        ];
    }
}
