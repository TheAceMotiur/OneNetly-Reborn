<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\WhatsAppFlow;
use App\Models\WhatsAppFlowEvent;
use App\Models\WhatsAppFlowSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppFlowEvent>
 */
class WhatsAppFlowEventFactory extends Factory
{
    /**
     * The model the factory creates.
     *
     * @var class-string<WhatsAppFlowEvent>
     */
    protected $model = WhatsAppFlowEvent::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'whatsapp_flow_id' => WhatsAppFlow::factory(),
            'whatsapp_flow_session_id' => WhatsAppFlowSession::factory(),
            'node_id' => 'n1',
            'node_type' => WhatsAppFlow::STEP_MESSAGE,
            'status' => WhatsAppFlowEvent::STATUS_OK,
            'detail' => null,
            'payload' => null,
            'duration_ms' => 12,
        ];
    }

    /**
     * Mark the node as failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => WhatsAppFlowEvent::STATUS_FAILED,
            'detail' => 'Could not send the flow message.',
        ]);
    }
}
