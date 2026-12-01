<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\WhatsAppDeal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppDeal>
 */
class WhatsAppDealFactory extends Factory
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
            'title' => fake()->words(3, true),
            'contact_phone' => fake()->numerify('1555######'),
            'contact_name' => fake()->name(),
            'value' => fake()->randomFloat(2, 50, 5000),
            'currency' => 'USD',
            'stage' => 'new',
            'owner_id' => null,
            'notes' => null,
            'closed_at' => null,
        ];
    }
}
