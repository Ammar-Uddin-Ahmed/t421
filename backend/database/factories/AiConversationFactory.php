<?php

namespace Database\Factories;

use App\Models\AiConversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AiConversation> */
class AiConversationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'mode' => AiConversation::MODE_ISLAMIC,
            'app' => 'combined',
            'title' => 'TEST conversation',
            'last_message_at' => now(),
        ];
    }

    public function arabic(string $scenario = 'cafe'): static
    {
        return $this->state(['mode' => AiConversation::MODE_ARABIC, 'scenario' => $scenario]);
    }
}
