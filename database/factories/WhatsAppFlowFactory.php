<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\WhatsAppFlow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppFlow>
 */
class WhatsAppFlowFactory extends Factory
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
            'name' => fake()->words(3, true),
            'trigger_type' => WhatsAppFlow::TRIGGER_KEYWORD,
            'trigger_keyword' => 'start',
            'description' => fake()->sentence(),
            'steps' => [
                ['type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Thanks for reaching out!'],
            ],
            'is_active' => true,
        ];
    }
}
