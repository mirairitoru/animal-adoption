<?php

namespace Database\Factories;

use App\Models\AdoptionMatch;
use App\Models\Animal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdoptionMatch>
 */
class AdoptionMatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'animal_id' => Animal::factory(),
            'status' => '譲渡準備中',
        ];
    }

    public function preparing(): static
    {
        return $this->state(fn () => [
            'status' => '譲渡準備中',
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn ()=> [
            'status' => '譲渡完了',
        ]);
    }
}
