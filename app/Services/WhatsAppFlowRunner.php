<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppFlow;
use App\Models\WhatsAppFlowSession;
use App\Models\WhatsAppTag;
use Illuminate\Support\Collection;

class WhatsAppFlowRunner
{
    /**
     * Start a flow for a contact unless they are already inside it.
     */
    public function enroll(Profile $profile, string $phone, ?string $name, WhatsAppFlow $flow): ?WhatsAppFlowSession
    {
        $existing = $flow->sessions()
            ->where('contact_phone', $phone)
            ->where('status', WhatsAppFlowSession::STATUS_ACTIVE)
            ->exists();

        if ($existing) {
            return null;
        }

        return $flow->sessions()->create([
            'profile_id' => $profile->id,
            'contact_phone' => $phone,
            'current_step' => 0,
            'status' => WhatsAppFlowSession::STATUS_ACTIVE,
            'context' => ['name' => $name],
            'next_run_at' => now(),
        ]);
    }

    /**
     * Start every active flow whose trigger keyword matches the message.
     */
    public function enrollMatching(Profile $profile, string $phone, ?string $name, string $body): bool
    {
        $enrolled = false;

        $profile->whatsappFlows()
            ->where('is_active', true)
            ->get()
            ->filter(fn (WhatsAppFlow $flow): bool => $flow->matches($body))
            ->each(function (WhatsAppFlow $flow) use ($profile, $phone, $name, &$enrolled): void {
                if ($this->enroll($profile, $phone, $name, $flow) !== null) {
                    $enrolled = true;
                }
            });

        return $enrolled;
    }

    /**
     * Advance every session that is due to run.
     */
    public function runDue(int $limit = 100): int
    {
        $sessions = WhatsAppFlowSession::query()
            ->where('status', WhatsAppFlowSession::STATUS_ACTIVE)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', now())
            ->orderBy('next_run_at')
            ->limit($limit)
            ->get();

        $sessions->each(fn (WhatsAppFlowSession $session) => $this->advance($session));

        return $sessions->count();
    }

    /**
     * Run the session until it needs to wait or finishes.
     */
    public function advance(WhatsAppFlowSession $session): void
    {
        $session->loadMissing('flow.profile');

        $flow = $session->flow;

        if (! $flow instanceof WhatsAppFlow || ! $flow->is_active) {
            $session->update(['status' => WhatsAppFlowSession::STATUS_STOPPED]);

            return;
        }

        $profile = $flow->profile;
        $steps = collect($flow->steps)->values();

        while ($session->current_step < $steps->count()) {
            /** @var array<string, mixed> $step */
            $step = $steps->get($session->current_step, []);

            if (! $this->runStep($session, $profile, $step)) {
                return;
            }

            $session->current_step = $session->current_step + 1;
            $session->save();
        }

        $session->update([
            'status' => WhatsAppFlowSession::STATUS_COMPLETED,
            'next_run_at' => null,
        ]);
    }

    /**
     * Run one flow step. Returns false when the session must wait or stop.
     *
     * @param  array<string, mixed>  $step
     */
    private function runStep(WhatsAppFlowSession $session, Profile $profile, array $step): bool
    {
        $type = (string) ($step['type'] ?? '');

        if ($type === WhatsAppFlow::STEP_DELAY) {
            $minutes = max(1, (int) ($step['minutes'] ?? 1));

            $session->update([
                'next_run_at' => now()->addMinutes($minutes),
                'current_step' => $session->current_step + 1,
            ]);

            return false;
        }

        if ($type === WhatsAppFlow::STEP_TAG) {
            $name = trim((string) ($step['name'] ?? ''));

            if ($name !== '') {
                $tag = WhatsAppTag::query()->firstOrCreate([
                    'profile_id' => $profile->id,
                    'name' => $name,
                ]);

                $conversation = WhatsAppConversation::record($profile, $session->contact_phone);
                $conversation->tags()->syncWithoutDetaching([$tag->id]);
            }

            return true;
        }

        $body = trim((string) ($step['body'] ?? ''));

        if ($body === '') {
            return true;
        }

        $message = app(WhatsAppClient::class)->sendText(
            $profile,
            $session->contact_phone,
            strtr($body, [
                '{name}' => (string) data_get($session->context, 'name', 'there'),
                '{restaurant}' => $profile->restaurantName(),
            ]),
            data_get($session->context, 'name'),
        );

        if ($message === null || ! $message->wasSent()) {
            $session->update([
                'status' => WhatsAppFlowSession::STATUS_FAILED,
                'last_error' => (string) ($message?->error ?? __('Could not send the flow message.')),
                'next_run_at' => null,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Count sessions by status for one page.
     *
     * @return Collection<string, int>
     */
    public function counts(Profile $profile): Collection
    {
        return WhatsAppFlowSession::query()
            ->where('profile_id', $profile->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
    }
}
