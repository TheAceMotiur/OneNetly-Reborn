<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\WhatsAppTag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppTag>
 */
class WhatsAppTagFactory extends Factory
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
            'name' => fake()->unique()->word(),
        ];
    }
}
