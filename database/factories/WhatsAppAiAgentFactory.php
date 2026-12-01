<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\WhatsAppAiAgent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppAiAgent>
 */
class WhatsAppAiAgentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'name' => 'Assistant',
            'tone' => 'friendly',
            'persona' => null,
            'instructions' => null,
            'knowledge_enabled' => true,
            'auto_reply' => true,
            'handoff_keywords' => null,
        ];
    }
}
