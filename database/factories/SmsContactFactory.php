<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\SmsContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsContact>
 */
class SmsContactFactory extends Factory
{
    /**
     * The model the factory creates.
     *
     * @var class-string<SmsContact>
     */
    protected $model = SmsContact::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'phone' => '+1555'.fake()->numerify('#######'),
            'name' => fake()->firstName(),
            'tags' => [],
            'opted_in' => true,
            'source' => SmsContact::SOURCE_MANUAL,
        ];
    }

    /**
     * A contact who may not receive marketing texts.
     */
    public function optedOut(): static
    {
        return $this->state(fn (array $attributes): array => [
            'opted_in' => false,
        ]);
    }
}
