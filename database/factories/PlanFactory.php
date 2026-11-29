<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(['free', 'pro', 'premium']);

        $names = ['free' => 'Starter', 'pro' => 'Plus', 'premium' => 'Pro'];
        $prices = ['free' => '0', 'pro' => '7.99', 'premium' => '16.99'];
        $yearlyPrices = ['free' => null, 'pro' => '79.99', 'premium' => '169.99'];

        $features = [
            'free' => ['basic links', 'click tracking'],
            'pro' => ['custom domain', 'analytics', 'priority support'],
            'premium' => ['unlimited links', 'advanced analytics', 'custom branding', 'api access'],
        ];

        return [
            'name' => $names[$type],
            'plan_type' => $type,
            'tool' => null,
            'price' => $prices[$type],
            'yearly_price' => $yearlyPrices[$type],
            'currency' => 'USD',
            'features' => $features[$type],
            'is_active' => true,
            'has_custom_domain' => $type !== 'free',
            'has_analytics' => $type !== 'free',
            'has_white_label' => $type !== 'free',
            'has_all_tools' => false,
            'position' => array_search($type, ['free', 'pro', 'premium'], true) ?: 0,
            'max_links' => $type === 'free' ? 5 : null,
            'max_restaurants' => $type === 'free' ? 1 : ($type === 'pro' ? 3 : null),
            'duration_days' => $type === 'free' ? null : 30,
            'trial_days' => $type === 'free' ? null : 7,
        ];
    }

    /**
     * Sell one automation tool on its own.
     */
    public function tool(string $tool): static
    {
        return $this->state(fn (): array => [
            'name' => Plan::TOOLS[$tool] ?? ucfirst($tool),
            'plan_type' => 'tool',
            'tool' => $tool,
            'price' => '14.99',
            'has_custom_domain' => false,
            'has_analytics' => false,
            'has_white_label' => false,
            'max_restaurants' => null,
            'duration_days' => 30,
        ]);
    }

    /**
     * Sell every automation tool as one bundle.
     */
    public function bundle(): static
    {
        return $this->state(fn (): array => [
            'name' => 'All tools bundle',
            'plan_type' => 'bundle',
            'tool' => null,
            'price' => '39.99',
            'has_custom_domain' => false,
            'has_analytics' => false,
            'has_white_label' => false,
            'max_restaurants' => null,
            'duration_days' => 30,
        ]);
    }
}
