<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\SmsCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsCampaign>
 */
class SmsCampaignFactory extends Factory
{
    /**
     * The model the factory creates.
     *
     * @var class-string<SmsCampaign>
     */
    protected $model = SmsCampaign::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'name' => fake()->words(3, true),
            'message' => 'Hi {name}, we have something new for you.',
            'audience' => SmsCampaign::AUDIENCE_ALL,
            'segment' => null,
            'status' => SmsCampaign::STATUS_DRAFT,
        ];
    }

    /**
     * A campaign waiting for its scheduled time.
     */
    public function scheduled(?string $at = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SmsCampaign::STATUS_SCHEDULED,
            'scheduled_at' => $at ?? now()->addHour(),
        ]);
    }
}
