<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Models\AiUsage;
use App\Models\AutomationActivity;
use App\Models\Profile;
use App\Models\User;
use App\Models\WhatsAppAiAgent;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppMessage;
use App\Services\AutomationLogger;
use App\Services\WhatsAppClient;
use App\Support\Ai\KnowledgeRetriever;
use App\Support\Automations\QuietHours;
use Throwable;

/**
 * Answers a customer message when no keyword rule matched.
 *
 * The fallback is opt-in per workspace, respects quiet hours and the account's
 * daily allowance, uses the business facts as ground truth, and tags the
 * message so owners can see which replies were written by AI.
 */
class AutomationResponder
{
    public function __construct(
        private readonly AiAssistant $assistant,
        private readonly AiQuota $quota,
        private readonly KnowledgeRetriever $retriever,
        private readonly QuietHours $quietHours,
    ) {}

    /**
     * Send an AI reply, or return false when the fallback must stay silent.
     */
    public function respond(Profile $profile, string $phone, string $body, ?string $name = null): bool
    {
        $account = $profile->user;

        if (! $account instanceof User || trim($body) === '') {
            return false;
        }

        if (! $profile->ai_fallback_enabled || ! $account->hasToolAccess('whatsapp')) {
            return false;
        }

        if (! $this->assistant->enabled() || $this->quietHours->isQuiet($profile)) {
            return false;
        }

        $agent = WhatsAppAiAgent::for($profile);

        if (! $agent->auto_reply) {
            return false;
        }

        if ($agent->shouldHandOff($body)) {
            app(AutomationLogger::class)->record($profile, 'whatsapp', 'ai_fallback', AutomationActivity::STATUS_SKIPPED, [
                'trigger' => 'inbound_message',
                'contact' => $phone,
                'contact_name' => $name,
                'rule' => 'AI handoff',
                'detail' => (string) __('Handed over to a human teammate.'),
            ]);

            return false;
        }

        $cap = max(0, (int) $profile->ai_fallback_daily_cap);

        if ($cap === 0 || $this->usedToday($account) >= $cap) {
            return false;
        }

        $conversationCap = $agent->conversationCap();

        if ($conversationCap > 0 && $this->repliesInConversation($profile, $phone) >= $conversationCap) {
            app(AutomationLogger::class)->record($profile, 'whatsapp', 'ai_fallback', AutomationActivity::STATUS_SKIPPED, [
                'trigger' => 'inbound_message',
                'contact' => $phone,
                'contact_name' => $name,
                'rule' => 'AI reply limit',
                'detail' => __('This conversation reached its AI reply limit, so a teammate can take over.'),
            ]);

            return false;
        }

        if (! app(WhatsAppClient::class)->isConfigured($account)) {
            return false;
        }

        if (! $account->is_admin && ($this->quota->budgetExceeded() || ! $this->quota->allows($account))) {
            return false;
        }

        $context = [
            'business' => $profile->restaurantName(),
            'about' => (string) $profile->bio,
            'opening_hours' => (string) ($profile->todayHoursLabel() ?? ''),
            'customer_message' => $body,
            'agent_name' => $agent->name,
            'agent_tone' => $agent->tone,
            'agent_persona' => (string) $agent->persona,
            'agent_instructions' => (string) $agent->instructions,
            ...($agent->knowledge_enabled ? $this->retriever->contextFor($account, $body) : []),
        ];

        $started = microtime(true);

        try {
            $reply = $this->assistant->generate(
                AiFeature::AutomationReply,
                $context,
                'Answer this customer message for the business.',
                $account,
            );
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        $text = trim(strtr($reply->text, [
            '{customer}' => $name ?: __('there'),
            '{restaurant}' => $profile->restaurantName(),
        ]));

        if ($text === '') {
            return false;
        }

        $this->quota->record(
            $account,
            AiFeature::AutomationReply,
            $reply,
            $body,
            (int) round((microtime(true) - $started) * 1000),
        );

        $message = app(WhatsAppClient::class)->sendText($profile, $phone, $text, $name);

        if ($message instanceof WhatsAppMessage) {
            $message->update([
                'meta' => [...(array) $message->meta, 'ai_generated' => true],
            ]);
        }

        $this->touchContact($profile, $phone, $name, $message);

        app(AutomationLogger::class)->record($profile, 'whatsapp', 'ai_fallback', match (true) {
            $message === null => AutomationActivity::STATUS_SKIPPED,
            $message->status === 'failed' => AutomationActivity::STATUS_FAILED,
            default => AutomationActivity::STATUS_SENT,
        }, [
            'trigger' => 'inbound_message',
            'contact' => $phone,
            'contact_name' => $name,
            'rule' => 'AI fallback',
            'detail' => $message === null
                ? (string) __('WhatsApp is not connected.')
                : (is_string($message->error) ? $message->error : null),
        ]);

        return $message?->wasSent() ?? false;
    }

    /**
     * AI replies sent today for this account.
     */
    private function usedToday(User $account): int
    {
        return AiUsage::query()
            ->where('user_id', $account->id)
            ->where('feature', AiFeature::AutomationReply->value)
            ->where('status', AiUsage::STATUS_OK)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
    }

    /**
     * AI replies sent to this contact in the last 24 hours.
     */
    private function repliesInConversation(Profile $profile, string $phone): int
    {
        return $profile->whatsappMessages()
            ->where('contact_phone', WhatsAppContact::normalisePhone($phone))
            ->where('direction', 'outbound')
            ->where('meta->ai_generated', true)
            ->where('created_at', '>=', now()->subDay())
            ->count();
    }

    /**
     * Keep the contact directory in sync when the fallback replies.
     */
    private function touchContact(Profile $profile, string $phone, ?string $name, ?WhatsAppMessage $message): void
    {
        $normalised = WhatsAppContact::normalisePhone($phone);

        if ($normalised === '') {
            return;
        }

        $contact = $profile->whatsappContacts()->firstOrCreate(
            ['phone' => $normalised],
            ['name' => $name, 'source' => 'automation', 'opted_in' => true],
        );

        $attributes = ['last_messaged_at' => now()];

        if ($name !== null && blank($contact->name)) {
            $attributes['name'] = $name;
        }

        if ($message?->wasSent()) {
            $attributes['source'] = $contact->source ?: 'automation';
        }

        $contact->update($attributes);
    }
}
