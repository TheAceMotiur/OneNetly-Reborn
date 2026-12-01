<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\WhatsAppTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppTemplate>
 */
class WhatsAppTemplateFactory extends Factory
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
            'name' => fake()->unique()->slug(2, false),
            'category' => 'marketing',
            'language' => 'en_US',
            'header' => null,
            'body' => 'Hi {{1}}, '.fake()->sentence(),
            'footer' => null,
            'buttons' => null,
            'status' => 'approved',
        ];
    }
}
