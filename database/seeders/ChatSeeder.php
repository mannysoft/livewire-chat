<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ChatSeeder extends Seeder
{
    public function run(): void
    {
        // Create demo users if not exist
        $users = collect([
            ['name' => 'Alice', 'email' => 'alice@example.com'],
            ['name' => 'Bob', 'email' => 'bob@example.com'],
            ['name' => 'Charlie', 'email' => 'charlie@example.com'],
        ])->map(function ($u) {
            return User::firstOrCreate(
                ['email' => $u['email']],
                ['name' => $u['name'], 'password' => Hash::make('password')]
            );
        });

        // Create pairwise conversations and messages
        $pairs = [
            ['alice@example.com', 'bob@example.com'],
            ['alice@example.com', 'charlie@example.com'],
            ['bob@example.com', 'charlie@example.com'],
        ];

        foreach ($pairs as [$a, $b]) {
            $u1 = $users->firstWhere('email', $a);
            $u2 = $users->firstWhere('email', $b);

            // Find or create conversation with exactly these two participants
            $conversation = Conversation::whereHas('participants', function ($q) use ($u1) {
                $q->where('users.id', $u1->id);
            })->whereHas('participants', function ($q) use ($u2) {
                $q->where('users.id', $u2->id);
            })->first();

            if (! $conversation) {
                $conversation = Conversation::create();
                $conversation->participants()->sync([$u1->id, $u2->id]);
            }

            if ($conversation->messages()->count() === 0) {
                Message::create([
                    'conversation_id' => $conversation->id,
                    'user_id' => $u1->id,
                    'body' => 'Hey there!',
                ]);
                Message::create([
                    'conversation_id' => $conversation->id,
                    'user_id' => $u2->id,
                    'body' => 'Hello! Great to chat here.',
                ]);
                $conversation->touch();
            }
        }
    }
}
