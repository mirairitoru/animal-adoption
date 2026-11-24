<?php

namespace Database\Seeders;

use App\Models\AdoptionMatch;
use App\Models\Animal;
use App\Models\Chat;
use App\Models\Favorite;
use App\Models\Message;
use App\Models\MessageRead;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'email' => 'test-user1@example.com',
            'password' => Hash::make('password1'),
        ]);
        User::factory()->create([
            'email' => 'test-user2@example.com',
            'password' => Hash::make('password2'),
        ]);
        $user = User::factory()->create([
            'email' => 'test-user3@example.com',
            'password' => Hash::make('password3'),
        ]);

        Organization::factory()->create([
            'email' => 'test-org1@example.com',
            'password' => Hash::make('password4'),
        ]);
        Organization::factory()->create([
            'email' => 'test-org2@example.com',
            'password' => Hash::make('password5'),
        ]);
        $organization = Organization::factory()->create([
            'email' => 'test-org3@example.com',
            'password' => Hash::make('password6'),
        ]);

        $pendingAnimal = Animal::factory()->count(12)->create([
            'organization_id' => $organization->id,
            'adoption_status' => '募集中',
        ]);

        Favorite::factory()->count(3)->create([
            'user_id' => $user->id,
            'animal_id' => $pendingAnimal->id,
            'status' => 'pending',
        ]);

        $matchedAnimal = Animal::factory()->count(3)->create([
            'organization_id' => $organization->id,
            'adoption_status' => 'マッチ中',
        ]);

        $match = AdoptionMatch::factory()->count(6)->create([
            'user_id' => $user->id,
            'animal_id' => $matchedAnimal->id,
            'status' => '譲渡準備中',
        ]);

        $chat = Chat::factory()->create([
            'match_id' => $match->id,
            'status' => 'active',
        ]);

        $userMessage = Message::factory()->fromUser($user->id)->create([
            'chat_id' => $chat->id,
        ]);

        $organizationMessage = Message::factory()->fromOrganization($organization->id)->create([
            'chat_id' => $chat->id
        ]);

        MessageRead::factory()->byOrganization($organization->id)->create([
            'message_id' => $userMessage->id,
        ]);

        MessageRead::factory()->byUser($user->id)->create([
            'message_id' => $organizationMessage->id,
        ]);
    }
}
