<?php

namespace Database\Seeders;

use App\Models\PlanCoupon;
use Illuminate\Database\Seeder;

class PlanCouponSeeder extends Seeder
{
    /**
     * Seed the launch discount code.
     */
    public function run(): void
    {
        PlanCoupon::query()->firstOrCreate(
            ['code' => 'LAUNCH20'],
            [
                'type' => PlanCoupon::TYPE_PERCENT,
                'value' => '20',
                'max_uses' => 200,
                'used_count' => 0,
                'expires_at' => now()->addDays(90)->toDateString(),
                'is_active' => true,
            ],
        );
    }
}
