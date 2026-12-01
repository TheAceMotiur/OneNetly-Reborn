<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\WhatsAppConversation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppConversation>
 */
class WhatsAppConversationFactory extends Factory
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
            'channel' => 'whatsapp',
            'contact_handle' => $handle = fake()->numerify('1555######'),
            'contact_phone' => $handle,
            'contact_name' => fake()->name(),
            'status' => WhatsAppConversation::STATUS_OPEN,
            'priority' => WhatsAppConversation::PRIORITY_NORMAL,
            'assigned_to' => null,
            'is_archived' => false,
            'is_pinned' => false,
            'unread_count' => 0,
            'last_message_at' => now(),
            'snoozed_until' => null,
        ];
    }

    /**
     * Mark the conversation as awaiting a reply.
     */
    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => WhatsAppConversation::STATUS_PENDING]);
    }

    /**
     * Mark the conversation as archived.
     */
    public function archived(): static
    {
        return $this->state(fn (): array => [
            'is_archived' => true,
            'status' => WhatsAppConversation::STATUS_RESOLVED,
        ]);
    }
}
