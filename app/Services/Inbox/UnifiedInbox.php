<?php

namespace App\Services\Inbox;

use App\Enums\InboxChannel;
use App\Models\Profile;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;

/**
 * Writes Instagram and Messenger traffic into the shared inbox tables.
 *
 * WhatsApp already uses these tables directly; mirroring the other networks
 * here lets one screen list, tag and answer every customer thread without the
 * per-tool inboxes losing their own history.
 */
class UnifiedInbox
{
    /**
     * Find or open the conversation for one handle on one channel.
     */
    public function conversation(
        Profile $profile,
        InboxChannel $channel,
        string $handle,
        ?string $name = null,
        bool $inbound = false,
    ): WhatsAppConversation {
        $conversation = $profile->whatsappConversations()->firstOrNew([
            'channel' => $channel->value,
            'contact_handle' => $handle,
        ]);

        $conversation->contact_phone = $handle;
        $conversation->last_message_at = now();

        if (filled($name) && blank($conversation->contact_name)) {
            $conversation->contact_name = $name;
        }

        if ($inbound) {
            $conversation->unread_count = (int) $conversation->unread_count + 1;
            $conversation->is_archived = false;

            if ($conversation->status === WhatsAppConversation::STATUS_RESOLVED) {
                $conversation->status = WhatsAppConversation::STATUS_OPEN;
            }
        }

        $conversation->save();

        return $conversation;
    }

    /**
     * Store one inbound message and bump its thread.
     *
     * @param  array<string, mixed>  $meta
     */
    public function inbound(
        Profile $profile,
        InboxChannel $channel,
        string $handle,
        ?string $name,
        ?string $body,
        ?string $externalId = null,
        array $meta = [],
    ): WhatsAppMessage {
        $message = $this->store($profile, $channel, $handle, $name, [
            'direction' => 'inbound',
            'body' => $body,
            'status' => 'received',
            'external_id' => $externalId,
            'meta' => $meta === [] ? null : $meta,
        ]);

        $this->conversation($profile, $channel, $handle, $name, true);

        return $message;
    }

    /**
     * Store one outbound message handed to the network.
     */
    public function outbound(
        Profile $profile,
        InboxChannel $channel,
        string $handle,
        ?string $name,
        ?string $body,
        string $status = 'sent',
        ?string $error = null,
        ?string $externalId = null,
    ): WhatsAppMessage {
        $message = $this->store($profile, $channel, $handle, $name, [
            'direction' => 'outbound',
            'body' => $body,
            'status' => $status,
            'error' => $error,
            'external_id' => $externalId,
        ]);

        $this->conversation($profile, $channel, $handle, $name);

        return $message;
    }

    /**
     * Persist the shared message row for a channel.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function store(
        Profile $profile,
        InboxChannel $channel,
        string $handle,
        ?string $name,
        array $attributes,
    ): WhatsAppMessage {
        return $profile->whatsappMessages()->create([
            'contact_phone' => $handle,
            'channel' => $channel->value,
            'contact_handle' => $handle,
            'contact_name' => $name,
            'message_type' => 'text',
            'template_name' => null,
            ...$attributes,
        ]);
    }
}
