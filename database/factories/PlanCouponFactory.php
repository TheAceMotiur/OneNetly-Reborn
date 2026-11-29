<?php

namespace Database\Factories;

use App\Models\PlanCoupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PlanCoupon>
 */
class PlanCouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(Str::random(8)),
            'type' => PlanCoupon::TYPE_PERCENT,
            'value' => '20',
            'max_uses' => 100,
            'used_count' => 0,
            'expires_at' => now()->addMonth()->toDateString(),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the coupon has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (): array => [
            'expires_at' => now()->subDay()->toDateString(),
        ]);
    }
}
