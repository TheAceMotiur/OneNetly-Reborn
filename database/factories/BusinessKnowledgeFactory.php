<?php

namespace Database\Factories;

use App\Models\BusinessKnowledge;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessKnowledge>
 */
class BusinessKnowledgeFactory extends Factory
{
    /**
     * The model the factory creates.
     *
     * @var class-string<BusinessKnowledge>
     */
    protected $model = BusinessKnowledge::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->words(3, true),
            'content' => fake()->sentence(18),
            'is_active' => true,
        ];
    }

    /**
     * Hide the entry from the assistant without deleting it.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
