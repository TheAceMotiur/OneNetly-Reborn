<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the three subscription plans and retire the old add-on tiers.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'plan_type' => 'free',
                'tool' => null,
                'price' => '0',
                'yearly_price' => null,
                'currency' => 'USD',
                'features' => [
                    'Bio page with 5 links',
                    'One restaurant menu with QR ordering',
                    'Short links, QR codes and résumé builder',
                    'Basic views and clicks',
                    'Widget library',
                ],
                'is_active' => true,
                'has_custom_domain' => false,
                'has_analytics' => false,
                'has_white_label' => false,
                'has_all_tools' => false,
                'usage_limits' => null,
                'position' => 0,
                'max_links' => 5,
                'max_restaurants' => 1,
                'duration_days' => null,
                'trial_days' => null,
            ],
            [
                'name' => 'Plus',
                'plan_type' => 'pro',
                'tool' => null,
                'price' => '7.99',
                'yearly_price' => '79.99',
                'currency' => 'USD',
                'features' => [
                    'Unlimited links on every page',
                    'Three restaurants with ordering and kitchen display',
                    'Your own domain with SSL',
                    'Full analytics with CSV export',
                    'Remove OneNetly branding',
                    'Priority email support',
                ],
                'is_active' => true,
                'has_custom_domain' => true,
                'has_analytics' => true,
                'has_white_label' => true,
                'has_all_tools' => false,
                'usage_limits' => null,
                'position' => 1,
                'max_links' => null,
                'max_restaurants' => 3,
                'duration_days' => 30,
                'trial_days' => 7,
            ],
            [
                'name' => 'Pro',
                'plan_type' => 'premium',
                'tool' => null,
                'price' => '16.99',
                'yearly_price' => '169.99',
                'currency' => 'USD',
                'features' => [
                    'Everything in Plus',
                    'All five automation channels included',
                    'WhatsApp, Instagram, Facebook, X and email',
                    'Shared team inbox on every channel',
                    'Unlimited restaurants and team members',
                    'POS API, webhooks and signed payloads',
                ],
                'is_active' => true,
                'has_custom_domain' => true,
                'has_analytics' => true,
                'has_white_label' => true,
                'has_all_tools' => true,
                'usage_limits' => [
                    'whatsapp_message' => 500,
                    'facebook_message' => 0,
                    'instagram_message' => 0,
                    'twitter_post' => 100,
                    'email_sent' => 5000,
                ],
                'position' => 2,
                'max_links' => null,
                'max_restaurants' => null,
                'duration_days' => 30,
                'trial_days' => 7,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(
                ['plan_type' => $plan['plan_type'], 'tool' => null],
                $plan,
            );
        }

        Plan::query()
            ->whereIn('plan_type', ['tool', 'bundle'])
            ->update(['is_active' => false]);

        $this->call(PlanCouponSeeder::class);
    }
}
