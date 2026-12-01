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
    public function enroll(Profile $profile, string $phone, ?string $name, WhatsAppFlow $flow, ?string $body = null): ?WhatsAppFlowSession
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
            'current_node' => $flow->firstNode(),
            'status' => WhatsAppFlowSession::STATUS_ACTIVE,
            'context' => ['name' => $name, 'last_message' => $body],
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
            ->each(function (WhatsAppFlow $flow) use ($profile, $phone, $name, $body, &$enrolled): void {
                if ($this->enroll($profile, $phone, $name, $flow, $body) !== null) {
                    $enrolled = true;
                }
            });

        return $enrolled;
    }

    /**
     * Start every active flow that runs on a brand new contact.
     */
    public function enrollForNewContact(Profile $profile, string $phone, ?string $name, ?string $body = null): bool
    {
        $enrolled = false;

        $profile->whatsappFlows()
            ->where('is_active', true)
            ->get()
            ->filter(fn (WhatsAppFlow $flow): bool => $flow->startsOnNewContact())
            ->each(function (WhatsAppFlow $flow) use ($profile, $phone, $name, $body, &$enrolled): void {
                if ($this->enroll($profile, $phone, $name, $flow, $body) !== null) {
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
     * Walk the running session from its current node until it waits or finishes.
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
        $nodes = $flow->nodes();

        $session->forceFill(['current_node' => $this->resumeNode($session, $flow)])->save();

        $guard = 0;
        $limit = max(25, count($nodes) * 3);

        while ($guard < $limit) {
            $guard++;

            $current = (string) $session->current_node;

            if ($current === WhatsAppFlow::END || ! isset($nodes[$current])) {
                $this->complete($session, $flow);

                return;
            }

            /** @var array<string, mixed> $step */
            $step = $nodes[$current];
            $next = $this->runStep($session, $profile, $flow, $step, $current);

            if ($next === null) {
                return;
            }

            if ($next === WhatsAppFlow::END) {
                $this->complete($session, $flow);

                return;
            }

            $session->forceFill([
                'current_node' => $next,
                'current_step' => $flow->nodeIndex($next),
            ])->save();
        }

        $session->update([
            'status' => WhatsAppFlowSession::STATUS_FAILED,
            'last_error' => __('The flow looped without finishing.'),
            'next_run_at' => null,
        ]);
    }

    /**
     * Run one flow step. Returns the next node, END, or null to wait or stop.
     *
     * @param  array<string, mixed>  $step
     */
    private function runStep(WhatsAppFlowSession $session, Profile $profile, WhatsAppFlow $flow, array $step, string $node): ?string
    {
        $type = (string) ($step['type'] ?? WhatsAppFlow::STEP_MESSAGE);
        $next = $flow->nextNode($node);

        if ($type === WhatsAppFlow::STEP_DELAY) {
            $minutes = max(1, (int) ($step['minutes'] ?? 1));

            $session->update([
                'next_run_at' => now()->addMinutes($minutes),
                'current_node' => $next,
                'current_step' => $flow->nodeIndex($next),
            ]);

            return null;
        }

        if ($type === WhatsAppFlow::STEP_CONDITION) {
            return $this->conditionTarget($session, $profile, $step, $next);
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

            return $next;
        }

        $body = trim((string) ($step['body'] ?? ''));

        if ($body === '') {
            return $next;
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

            return null;
        }

        return $next;
    }

    /**
     * The node a condition step jumps to.
     *
     * @param  array<string, mixed>  $step
     */
    private function conditionTarget(WhatsAppFlowSession $session, Profile $profile, array $step, string $fallback): string
    {
        $matched = $this->conditionMatches($session, $profile, $step);
        $target = trim((string) ($matched
            ? ($step['when_matched'] ?? '')
            : ($step['when_not'] ?? '')));

        return $target !== '' ? $target : $fallback;
    }

    /**
     * Evaluate a condition against the message that started the flow or the contact's tags.
     *
     * @param  array<string, mixed>  $step
     */
    private function conditionMatches(WhatsAppFlowSession $session, Profile $profile, array $step): bool
    {
        $value = mb_strtolower(trim((string) ($step['value'] ?? '')));

        if ($value === '') {
            return false;
        }

        if ((string) ($step['field'] ?? WhatsAppFlow::CONDITION_MESSAGE) === WhatsAppFlow::CONDITION_TAG) {
            $tag = WhatsAppTag::query()
                ->where('profile_id', $profile->id)
                ->whereRaw('LOWER(name) = ?', [$value])
                ->first();

            if ($tag === null) {
                return false;
            }

            return WhatsAppConversation::record($profile, $session->contact_phone)
                ->tags()
                ->whereKey($tag->id)
                ->exists();
        }

        $message = mb_strtolower((string) data_get($session->context, 'last_message', ''));

        return str_contains($message, $value);
    }

    /**
     * Where to pick the session up, including sessions saved before branches existed.
     */
    private function resumeNode(WhatsAppFlowSession $session, WhatsAppFlow $flow): string
    {
        $current = trim((string) ($session->current_node ?? ''));

        if ($current !== '') {
            return $current;
        }

        return $flow->nodeIdAt((int) $session->current_step) ?? WhatsAppFlow::END;
    }

    /**
     * Mark the session as finished.
     */
    private function complete(WhatsAppFlowSession $session, WhatsAppFlow $flow): void
    {
        $session->update([
            'status' => WhatsAppFlowSession::STATUS_COMPLETED,
            'current_node' => WhatsAppFlow::END,
            'current_step' => count($flow->nodes()),
            'next_run_at' => null,
        ]);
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
