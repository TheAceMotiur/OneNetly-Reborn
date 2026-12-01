<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\WhatsAppSavedReply;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppSavedReply>
 */
class WhatsAppSavedReplyFactory extends Factory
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
            'title' => fake()->words(2, true),
            'body' => fake()->sentence(),
        ];
    }
}
