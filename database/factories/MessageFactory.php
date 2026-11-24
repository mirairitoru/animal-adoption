<?php

namespace Database\Factories;

use App\Models\Chat;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'chat_id' => null,
            'sender_type' => 'user',
            'sender_id' => 1,
            'message' => fake('ja_JP')->randomElement([
                'はじめまして、よろしくお願いします',
                'この子について詳しく教えていただけますか？',
                '見学の日程について相談したいです。',
                'ありがとうございます。よろしくお願いします。',
                '飼育環境について詳しくお伝えします。',
                '家族と相談して、ぜひお迎えしたいと思っています。',
                'ご連絡ありがとうございます。',
                '必要な準備について教えていただけますか？',
            ]),
        ];
    }

    public function fromOrganization(int $organizationId): static
    {
        return $this->state([
            'sender_type' => 'organization',
            'sender_id' => $organizationId,
        ]);
    }

    public function fromUser(int $userId): static
    {
        return $this->state([
            'sender_type' => 'user',
            'sender_id' => $userId,
        ]);
    }
}
