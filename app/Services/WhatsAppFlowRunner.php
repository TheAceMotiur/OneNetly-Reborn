<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppFlow;
use App\Models\WhatsAppFlowEvent;
use App\Models\WhatsAppFlowSession;
use App\Models\WhatsAppTag;
use App\Services\Automations\AutomationGuard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Walks a contact through a WhatsApp flow, node by node.
 *
 * A run moves forward until it has to wait (a delay or a question), finishes,
 * or fails. Every node it executes is written to the run log so the owner can
 * see exactly where a conversation stopped and why.
 */
class WhatsAppFlowRunner
{
    /**
     * How long an idle run keeps waiting before it is cleaned up.
     */
    public const STALE_DAYS = 7;

    /**
     * How long node logs are kept.
     */
    public const LOG_DAYS = 30;

    /**
     * Start a flow for a contact unless they are already inside it.
     */
    public function enroll(Profile $profile, string $phone, ?string $name, WhatsAppFlow $flow, ?string $body = null): ?WhatsAppFlowSession
    {
        $existing = $flow->sessions()
            ->where('contact_phone', $phone)
            ->whereIn('status', [WhatsAppFlowSession::STATUS_ACTIVE, WhatsAppFlowSession::STATUS_WAITING])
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
     * Store a contact's reply in the variable a form node is waiting for, then continue.
     */
    public function resumeWaiting(Profile $profile, string $phone, string $body): bool
    {
        $session = WhatsAppFlowSession::query()
            ->where('profile_id', $profile->id)
            ->where('contact_phone', $phone)
            ->where('status', WhatsAppFlowSession::STATUS_WAITING)
            ->latest('id')
            ->first();

        if (! $session instanceof WhatsAppFlowSession) {
            return false;
        }

        $flow = $session->flow;

        if (! $flow instanceof WhatsAppFlow || ! $flow->is_active) {
            $session->update([
                'status' => WhatsAppFlowSession::STATUS_STOPPED,
                'last_error' => __('The flow was paused or deleted.'),
                'next_run_at' => null,
            ]);

            return true;
        }

        $node = (string) $session->current_node;
        $step = $flow->node($node) ?? [];
        $variable = $this->variableName($step);
        $context = (array) $session->context;
        $vars = (array) ($context['vars'] ?? []);

        if ($variable !== '') {
            $vars[$variable] = Str::limit(trim($body), 500, '');
        }

        $context['vars'] = $vars;
        $context['last_message'] = trim($body);

        $next = $flow->nextNode($node);

        $session->forceFill([
            'context' => $context,
            'current_node' => $next,
            'current_step' => $flow->nodeIndex($next),
            'status' => WhatsAppFlowSession::STATUS_ACTIVE,
            'last_error' => null,
            'next_run_at' => now(),
        ])->save();

        $this->recordEvent(
            $session,
            $flow,
            ['type' => WhatsAppFlow::STEP_FORM],
            $node,
            WhatsAppFlowEvent::STATUS_OK,
            $variable !== ''
                ? __('Saved the reply in “:name”.', ['name' => $variable])
                : __('Saved the reply.'),
            ['reply' => Str::limit(trim($body), 300, '')],
            0,
        );

        if ($next === WhatsAppFlow::END) {
            $this->complete($session, $flow);

            return true;
        }

        $this->advance($session);

        return true;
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
     * Stop runs that have been idle for too long and trim old node logs.
     */
    public function prune(int $days = self::STALE_DAYS): int
    {
        $cutoff = now()->subDays($days);
        $stopped = 0;

        WhatsAppFlowSession::query()
            ->whereIn('status', [WhatsAppFlowSession::STATUS_ACTIVE, WhatsAppFlowSession::STATUS_WAITING])
            ->where('updated_at', '<', $cutoff)
            ->limit(500)
            ->get()
            ->each(function (WhatsAppFlowSession $session) use ($days, &$stopped): void {
                $session->update([
                    'status' => WhatsAppFlowSession::STATUS_STOPPED,
                    'last_error' => __('Stopped after :days days without activity.', ['days' => $days]),
                    'next_run_at' => null,
                ]);

                if ($session->flow instanceof WhatsAppFlow) {
                    $this->recordEvent(
                        $session,
                        $session->flow,
                        ['type' => 'system'],
                        null,
                        WhatsAppFlowEvent::STATUS_SKIPPED,
                        __('Stale run stopped.'),
                        null,
                        0,
                    );
                }

                $stopped++;
            });

        WhatsAppFlowEvent::query()
            ->where('created_at', '<', now()->subDays(self::LOG_DAYS))
            ->delete();

        return $stopped;
    }

    /**
     * Walk the running session from its current node until it waits or finishes.
     */
    public function advance(WhatsAppFlowSession $session): void
    {
        $session->loadMissing('flow.profile');

        $flow = $session->flow;

        if (! $flow instanceof WhatsAppFlow || ! $flow->is_active) {
            $session->update([
                'status' => WhatsAppFlowSession::STATUS_STOPPED,
                'last_error' => __('The flow was paused or deleted.'),
                'next_run_at' => null,
            ]);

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
            $started = microtime(true);
            $outcome = $this->runStep($session, $profile, $flow, $step, $current);

            $this->recordEvent(
                $session,
                $flow,
                $step,
                $current,
                $outcome['status'],
                $outcome['detail'],
                $outcome['payload'],
                (int) round((microtime(true) - $started) * 1000),
            );

            if ($outcome['next'] === null) {
                return;
            }

            if ($outcome['next'] === WhatsAppFlow::END) {
                $this->complete($session, $flow);

                return;
            }

            $session->forceFill([
                'current_node' => $outcome['next'],
                'current_step' => $flow->nodeIndex($outcome['next']),
            ])->save();
        }

        $session->update([
            'status' => WhatsAppFlowSession::STATUS_FAILED,
            'last_error' => __('The flow looped without finishing.'),
            'next_run_at' => null,
        ]);
    }

    /**
     * Run one node. The next value is null to stop, END to finish.
     *
     * @param  array<string, mixed>  $step
     * @return array{next: string|null, status: string, detail: string|null, payload: array<string, mixed>|null}
     */
    private function runStep(WhatsAppFlowSession $session, Profile $profile, WhatsAppFlow $flow, array $step, string $node): array
    {
        $type = (string) ($step['type'] ?? WhatsAppFlow::STEP_MESSAGE);
        $next = $flow->nextNode($node);

        return match ($type) {
            WhatsAppFlow::STEP_DELAY => $this->runDelay($session, $flow, $step, $next),
            WhatsAppFlow::STEP_CONDITION => $this->runCondition($session, $profile, $step, $next),
            WhatsAppFlow::STEP_TAG => $this->runTag($session, $profile, $step, $next),
            WhatsAppFlow::STEP_ASSIGN => $this->runAssign($session, $profile, $step, $next),
            WhatsAppFlow::STEP_WEBHOOK => $this->runWebhook($session, $profile, $flow, $step, $node, $next),
            WhatsAppFlow::STEP_SUBFLOW => $this->runSubflow($session, $profile, $step, $next),
            WhatsAppFlow::STEP_FORM => $this->runForm($session, $profile, $step),
            WhatsAppFlow::STEP_APPOINTMENT => $this->runAppointment($session, $profile, $flow, $step, $next),
            default => $this->runMessage($session, $profile, $step, $next),
        };
    }

    /**
     * Wait before the next node runs.
     *
     * @param  array<string, mixed>  $step
     * @return array{next: string|null, status: string, detail: string|null, payload: array<string, mixed>|null}
     */
    private function runDelay(WhatsAppFlowSession $session, WhatsAppFlow $flow, array $step, string $next): array
    {
        $minutes = max(1, (int) ($step['minutes'] ?? 1));

        $session->update([
            'next_run_at' => now()->addMinutes($minutes),
            'current_node' => $next,
            'current_step' => $flow->nodeIndex($next),
        ]);

        return $this->outcome(null, WhatsAppFlowEvent::STATUS_WAITING, __('Waiting :minutes minute(s).', ['minutes' => $minutes]));
    }

    /**
     * Branch on the starting message or the contact's tags.
     *
     * @param  array<string, mixed>  $step
     * @return array{next: string|null, status: string, detail: string|null, payload: array<string, mixed>|null}
     */
    private function runCondition(WhatsAppFlowSession $session, Profile $profile, array $step, string $fallback): array
    {
        $matched = $this->conditionMatches($session, $profile, $step);
        $target = trim((string) ($matched
            ? ($step['when_matched'] ?? '')
            : ($step['when_not'] ?? '')));

        return $this->outcome(
            $target !== '' ? $target : $fallback,
            WhatsAppFlowEvent::STATUS_OK,
            $matched ? __('The condition matched.') : __('The condition did not match.'),
            ['matched' => $matched, 'target' => $target !== '' ? $target : $fallback],
        );
    }

    /**
     * Tag the contact's conversation.
     *
     * @param  array<string, mixed>  $step
     * @return array{next: string|null, status: string, detail: string|null, payload: array<string, mixed>|null}
     */
    private function runTag(WhatsAppFlowSession $session, Profile $profile, array $step, string $next): array
    {
        $name = trim((string) ($step['name'] ?? ''));

        if ($name === '') {
            return $this->outcome($next, WhatsAppFlowEvent::STATUS_SKIPPED, __('No tag name was set.'));
        }

        $this->tag($session, $profile, $name);

        return $this->outcome($next, WhatsAppFlowEvent::STATUS_OK, __('Tagged “:name”.', ['name' => $name]), ['tag' => $name]);
    }

    /**
     * Store a value the later messages and branches can use.
     *
     * @param  array<string, mixed>  $step
     * @return array{next: string|null, status: string, detail: string|null, payload: array<string, mixed>|null}
     */
    private function runAssign(WhatsAppFlowSession $session, Profile $profile, array $step, string $next): array
    {
        $variable = $this->variableName($step);
        $value = Str::limit($this->render($session, $profile, (string) ($step['value'] ?? '')), 500, '');

        if ($variable === '') {
            return $this->outcome($next, WhatsAppFlowEvent::STATUS_SKIPPED, __('No variable name was set.'));
        }

        $context = (array) $session->context;
        $vars = (array) ($context['vars'] ?? []);
        $vars[$variable] = $value;
        $context['vars'] = $vars;

        $session->forceFill(['context' => $context])->save();

        return $this->outcome(
            $next,
            WhatsAppFlowEvent::STATUS_OK,
            __('Set :name.', ['name' => $variable]),
            ['variable' => $variable, 'value' => $value],
        );
    }

    /**
     * POST the run to an external endpoint. A rejected call is logged but does
     * not stop the conversation, so a broken webhook never strands a customer.
     *
     * @param  array<string, mixed>  $step
     * @return array{next: string|null, status: string, detail: string|null, payload: array<string, mixed>|null}
     */
    private function runWebhook(WhatsAppFlowSession $session, Profile $profile, WhatsAppFlow $flow, array $step, string $node, string $next): array
    {
        $url = trim((string) ($step['url'] ?? ''));

        if (! $this->isPublicUrl($url)) {
            return $this->outcome($next, WhatsAppFlowEvent::STATUS_SKIPPED, __('The webhook link is not a public http(s) address.'));
        }

        $payload = [
            'event' => 'whatsapp.flow.webhook',
            'flow' => $flow->name,
            'contact' => $session->contact_phone,
            'node' => $node,
            'message' => $this->render($session, $profile, (string) ($step['payload'] ?? '')),
            'sent_at' => now()->toIso8601String(),
        ];

        try {
            $response = Http::timeout(5)->acceptJson()->post($url, $payload);

            if ($response->failed()) {
                return $this->outcome(
                    $next,
                    WhatsAppFlowEvent::STATUS_FAILED,
                    __('The webhook answered with :status.', ['status' => $response->status()]),
                    ['status' => $response->status(), 'body' => Str::limit($response->body(), 300)],
                );
            }

            return $this->outcome(
                $next,
                WhatsAppFlowEvent::STATUS_OK,
                __('The webhook answered with :status.', ['status' => $response->status()]),
                ['status' => $response->status()],
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->outcome($next, WhatsAppFlowEvent::STATUS_FAILED, __('The webhook could not be reached.'));
        }
    }

    /**
     * Start another flow for the same contact, then continue this one.
     *
     * @param  array<string, mixed>  $step
     * @return array{next: string|null, status: string, detail: string|null, payload: array<string, mixed>|null}
     */
    private function runSubflow(WhatsAppFlowSession $session, Profile $profile, array $step, string $next): array
    {
        $flowId = (int) ($step['flow_id'] ?? 0);

        $target = WhatsAppFlow::query()
            ->where('profile_id', $profile->id)
            ->whereKey($flowId)
            ->first();

        if (! $target instanceof WhatsAppFlow || ! $target->is_active) {
            return $this->outcome($next, WhatsAppFlowEvent::STATUS_SKIPPED, __('The subflow is missing or paused.'));
        }

        $enrolled = $this->enroll(
            $profile,
            $session->contact_phone,
            data_get($session->context, 'name'),
            $target,
            (string) data_get($session->context, 'last_message', ''),
        ) !== null;

        return $this->outcome(
            $next,
            $enrolled ? WhatsAppFlowEvent::STATUS_OK : WhatsAppFlowEvent::STATUS_SKIPPED,
            $enrolled
                ? __('Started “:flow”.', ['flow' => $target->name])
                : __('“:flow” is already running for this contact.', ['flow' => $target->name]),
            ['flow_id' => $target->id, 'started' => $enrolled],
        );
    }

    /**
     * Ask a question and pause until the contact answers it.
     *
     * @param  array<string, mixed>  $step
     * @return array{next: string|null, status: string, detail: string|null, payload: array<string, mixed>|null}
     */
    private function runForm(WhatsAppFlowSession $session, Profile $profile, array $step): array
    {
        $body = $this->render($session, $profile, (string) ($step['body'] ?? ''));

        if ($body !== '') {
            $blocked = $this->guardReason($profile, $session);

            if ($blocked !== null) {
                $this->stopBlocked($session, $blocked);

                return $this->outcome(null, WhatsAppFlowEvent::STATUS_SKIPPED, $blocked);
            }

            $message = app(WhatsAppClient::class)->sendText(
                $profile,
                $session->contact_phone,
                $body,
                data_get($session->context, 'name'),
            );

            if ($message === null || ! $message->wasSent()) {
                $session->update([
                    'status' => WhatsAppFlowSession::STATUS_FAILED,
                    'last_error' => (string) ($message?->error ?? __('Could not send the flow message.')),
                    'next_run_at' => null,
                ]);

                return $this->outcome(null, WhatsAppFlowEvent::STATUS_FAILED, (string) ($message?->error ?? __('Could not send the flow message.')));
            }
        }

        $variable = $this->variableName($step);

        $session->update([
            'status' => WhatsAppFlowSession::STATUS_WAITING,
            'next_run_at' => null,
        ]);

        return $this->outcome(
            null,
            WhatsAppFlowEvent::STATUS_WAITING,
            $variable !== ''
                ? __('Waiting for “:name”.', ['name' => $variable])
                : __('Waiting for the contact to answer.'),
            ['variable' => $variable, 'body' => $body],
        );
    }

    /**
     * Send the booking message, tag the contact and note the request for the team.
     *
     * @param  array<string, mixed>  $step
     * @return array{next: string|null, status: string, detail: string|null, payload: array<string, mixed>|null}
     */
    private function runAppointment(WhatsAppFlowSession $session, Profile $profile, WhatsAppFlow $flow, array $step, string $next): array
    {
        $body = $this->render($session, $profile, (string) ($step['body'] ?? ''));
        $tagName = trim((string) ($step['name'] ?? '')) ?: 'appointment';

        if ($body !== '') {
            $blocked = $this->guardReason($profile, $session);

            if ($blocked !== null) {
                $this->stopBlocked($session, $blocked);

                return $this->outcome(null, WhatsAppFlowEvent::STATUS_SKIPPED, $blocked);
            }

            $message = app(WhatsAppClient::class)->sendText(
                $profile,
                $session->contact_phone,
                $body,
                data_get($session->context, 'name'),
            );

            if ($message === null || ! $message->wasSent()) {
                $session->update([
                    'status' => WhatsAppFlowSession::STATUS_FAILED,
                    'last_error' => (string) ($message?->error ?? __('Could not send the booking message.')),
                    'next_run_at' => null,
                ]);

                return $this->outcome(null, WhatsAppFlowEvent::STATUS_FAILED, (string) ($message?->error ?? __('Could not send the booking message.')));
            }
        }

        $this->tag($session, $profile, $tagName);

        $context = (array) $session->context;
        $context['appointment_requested_at'] = now()->toIso8601String();
        $session->forceFill(['context' => $context])->save();

        $conversation = WhatsAppConversation::record($profile, $session->contact_phone);

        $conversation->notes()->create([
            'user_id' => null,
            'body' => __('Appointment requested in the “:flow” flow.', ['flow' => $flow->name]),
        ]);

        return $this->outcome(
            $next,
            WhatsAppFlowEvent::STATUS_OK,
            __('Tagged “:name” and noted the request for the team.', ['name' => $tagName]),
            ['tag' => $tagName],
        );
    }

    /**
     * Send a plain message.
     *
     * @param  array<string, mixed>  $step
     * @return array{next: string|null, status: string, detail: string|null, payload: array<string, mixed>|null}
     */
    private function runMessage(WhatsAppFlowSession $session, Profile $profile, array $step, string $next): array
    {
        $body = $this->render($session, $profile, (string) ($step['body'] ?? ''));

        if ($body === '') {
            return $this->outcome($next, WhatsAppFlowEvent::STATUS_SKIPPED, __('The message was empty.'));
        }

        $blocked = $this->guardReason($profile, $session);

        if ($blocked !== null) {
            $this->stopBlocked($session, $blocked);

            return $this->outcome(null, WhatsAppFlowEvent::STATUS_SKIPPED, $blocked);
        }

        $message = app(WhatsAppClient::class)->sendText(
            $profile,
            $session->contact_phone,
            $body,
            data_get($session->context, 'name'),
        );

        if ($message === null || ! $message->wasSent()) {
            $error = (string) ($message?->error ?? __('Could not send the flow message.'));

            $session->update([
                'status' => WhatsAppFlowSession::STATUS_FAILED,
                'last_error' => $error,
                'next_run_at' => null,
            ]);

            return $this->outcome(null, WhatsAppFlowEvent::STATUS_FAILED, $error);
        }

        return $this->outcome($next, WhatsAppFlowEvent::STATUS_OK, null, [
            'body' => $body,
            'message_id' => $message->external_id,
        ]);
    }

    /**
     * Add a tag to the contact's conversation.
     */
    private function tag(WhatsAppFlowSession $session, Profile $profile, string $name): void
    {
        $tag = WhatsAppTag::query()->firstOrCreate([
            'profile_id' => $profile->id,
            'name' => $name,
        ]);

        WhatsAppConversation::record($profile, $session->contact_phone)
            ->tags()
            ->syncWithoutDetaching([$tag->id]);
    }

    /**
     * Why this contact may not be messaged right now, or null when they can.
     */
    private function guardReason(Profile $profile, WhatsAppFlowSession $session): ?string
    {
        $guard = app(AutomationGuard::class);
        $blocked = $guard->reason($profile, 'whatsapp', $session->contact_phone);

        return $blocked === null ? null : $guard->explanation($blocked);
    }

    /**
     * Stop a run whose contact opted out, was taken over, or is paused.
     */
    private function stopBlocked(WhatsAppFlowSession $session, string $reason): void
    {
        $session->update([
            'status' => WhatsAppFlowSession::STATUS_STOPPED,
            'last_error' => $reason,
            'next_run_at' => null,
        ]);
    }

    /**
     * Replace the placeholders a flow can use, including stored variables.
     */
    private function render(WhatsAppFlowSession $session, Profile $profile, string $message): string
    {
        $replacements = [
            '{name}' => (string) data_get($session->context, 'name', 'there'),
            '{restaurant}' => $profile->restaurantName(),
            '{phone}' => $session->contact_phone,
        ];

        foreach ((array) data_get($session->context, 'vars', []) as $name => $value) {
            if (is_scalar($value)) {
                $replacements['{'.$name.'}'] = (string) $value;
            }
        }

        return trim(strtr($message, $replacements));
    }

    /**
     * The variable a form or assign node writes to.
     *
     * @param  array<string, mixed>  $step
     */
    private function variableName(array $step): string
    {
        $name = strtolower(trim((string) ($step['variable'] ?? '')));

        return preg_match('/^[a-z][a-z0-9_]{0,39}$/', $name) === 1 ? $name : '';
    }

    /**
     * Refuse webhook targets that are not public http(s) addresses.
     */
    private function isPublicUrl(string $url): bool
    {
        $parts = parse_url($url);

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return true;
    }

    /**
     * Build a node result.
     *
     * @param  array<string, mixed>|null  $payload
     * @return array{next: string|null, status: string, detail: string|null, payload: array<string, mixed>|null}
     */
    private function outcome(?string $next, string $status, ?string $detail = null, ?array $payload = null): array
    {
        return [
            'next' => $next,
            'status' => $status,
            'detail' => $detail,
            'payload' => $payload,
        ];
    }

    /**
     * Write one node to the run log. Logging never breaks a run.
     *
     * @param  array<string, mixed>  $step
     * @param  array<string, mixed>|null  $payload
     */
    private function recordEvent(
        WhatsAppFlowSession $session,
        WhatsAppFlow $flow,
        array $step,
        ?string $node,
        string $status,
        ?string $detail,
        ?array $payload,
        int $durationMs,
    ): void {
        try {
            $session->events()->create([
                'profile_id' => $session->profile_id,
                'whatsapp_flow_id' => $flow->id,
                'node_id' => $node === null ? null : Str::limit($node, 40, ''),
                'node_type' => (string) ($step['type'] ?? WhatsAppFlow::STEP_MESSAGE),
                'status' => $status,
                'detail' => $detail,
                'payload' => $payload,
                'duration_ms' => max(0, $durationMs),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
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

        $context = (array) $session->context;
        $message = mb_strtolower((string) ($context['last_message'] ?? ''));

        if (str_contains($message, $value)) {
            return true;
        }

        foreach ((array) data_get($session->context, 'vars', []) as $stored) {
            if (is_scalar($stored) && str_contains(mb_strtolower((string) $stored), $value)) {
                return true;
            }
        }

        return false;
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
