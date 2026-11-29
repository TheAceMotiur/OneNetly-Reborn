<?php

namespace Database\Factories;

use App\Models\AiUsage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiUsage>
 */
class AiUsageFactory extends Factory
{
    /**
     * The model the factory creates.
     *
     * @var class-string<AiUsage>
     */
    protected $model = AiUsage::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'feature' => 'bio',
            'provider' => 'google',
            'model' => 'gemini-2.5-flash',
            'status' => AiUsage::STATUS_OK,
            'input_tokens' => 120,
            'output_tokens' => 60,
            'cost_usd' => 0.0001,
            'latency_ms' => 850,
            'cached' => false,
        ];
    }

    /**
     * Mark the generated text as kept by the customer.
     */
    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'accepted_at' => now(),
        ]);
    }

    /**
     * Mark the request as a provider failure.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AiUsage::STATUS_FAILED,
            'error' => 'Provider rejected the request.',
            'cost_usd' => 0,
        ]);
    }
}
