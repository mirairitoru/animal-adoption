<?php

namespace Database\Factories;

use App\Models\Message;
use App\Models\MessageRead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageRead>
 */
class MessageReadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'message_id' => Message::factory(),
            'reader_type' => 'user',
            'reader_id' => 1,
            'read_at' => now(),
        ];
    }

    public function byUser(int $userId): static
    {
        return $this->state([
            'reader_type' => 'user',
            'reader_id' => $userId,
            'read_at' => now(),
        ]);
    }

    public function byOrganization(int $organizationId): static
    {
        return $this->state([
            'reader_type' => 'organization',
            'reader_id' => $organizationId,
            'read_at' => now(),
        ]);
    }

    public function unread(): static
    {
        return $this->state([
            'read_at' => null,
        ]);
    }
}
