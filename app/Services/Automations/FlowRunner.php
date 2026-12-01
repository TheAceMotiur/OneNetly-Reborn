<?php

namespace App\Services\Automations;

use App\Models\AutomationActivity;
use App\Models\AutomationFlow;
use App\Models\AutomationFlowSession;
use App\Models\FacebookMessage;
use App\Models\InstagramMessage;
use App\Models\Profile;
use App\Services\AutomationLogger;
use App\Services\FacebookClient;
use App\Services\InstagramClient;
use App\Services\TwitterClient;
use App\Support\Automations\KeywordMatcher;
use Illuminate\Support\Str;

/**
 * Runs the multi-step conversation flows for Facebook, Instagram and Twitter.
 *
 * A flow sends its first step when the trigger matches, then remembers where
 * the contact is so their next message can pick one of the offered options and
 * jump forward. Facebook and Instagram keep the conversation going in a DM;
 * comment and mention flows only send their first step.
 *
 * Every automated message passes AutomationGuard first, so a contact who opted
 * out, a conversation a human took over, or a paused channel stays silent.
 */
class FlowRunner
{
    public function __construct(private readonly KeywordMatcher $matcher) {}

    /**
     * Continue a conversation the contact is already inside.
     */
    public function advance(Profile $profile, string $platform, string $contact, string $body, ?string $name = null): bool
    {
        if (trim($body) === '') {
            return false;
        }

        $session = AutomationFlowSession::query()
            ->where('profile_id', $profile->id)
            ->where('platform', $platform)
            ->where('contact', $contact)
            ->first();

        if (! $session instanceof AutomationFlowSession) {
            return false;
        }

        $flow = $session->flow;

        if (! $flow instanceof AutomationFlow
            || ! $flow->is_active
            || ($session->expires_at !== null && $session->expires_at->isPast())) {
            $session->delete();

            return false;
        }

        $step = $flow->step($session->step_index);
        $options = (array) ($step['options'] ?? []);
        $next = $this->nextStepFor($options, $body);

        if ($next === null) {
            // Nothing matched, so let the keyword rules answer instead.
            $session->delete();

            return false;
        }

        return $this->sendStep(
            $profile,
            $flow,
            $next,
            $contact,
            $name,
            null,
            false,
            $session,
            $this->optionLabel($options, $body),
        );
    }

    /**
     * Start the first flow whose trigger matches this message.
     *
     * @param  list<string>  $triggers  Trigger values in the order they should be tried.
     */
    public function start(
        Profile $profile,
        string $platform,
        string $contact,
        string $body,
        ?string $name = null,
        array $triggers = ['keyword', 'dm'],
        ?string $replyTo = null,
        bool $commentReply = false,
    ): bool {
        if (trim($body) === '' || $contact === '') {
            return false;
        }

        $flows = $profile->automationFlows()
            ->where('platform', $platform)
            ->where('is_active', true)
            ->whereIn('trigger', $triggers)
            ->get()
            ->sortBy(fn (AutomationFlow $flow): int => (int) array_search($flow->trigger, $triggers, true));

        foreach ($flows as $flow) {
            if (! $flow->matches($body, $this->matcher)) {
                continue;
            }

            return $this->sendStep($profile, $flow, 0, $contact, $name, $replyTo, $commentReply);
        }

        return false;
    }

    /**
     * Walk a flow without sending anything, for the builder's test panel.
     *
     * @param  array<int, string>  $answers
     * @return array{trigger_matches: bool, transcript: array<int, array<string, mixed>>, warnings: array<int, string>}
     */
    public function simulate(AutomationFlow $flow, string $message, array $answers = []): array
    {
        $transcript = [];
        $step = $flow->step(0);

        if ($step === null) {
            return [
                'trigger_matches' => false,
                'transcript' => [],
                'warnings' => $this->warnings($flow),
            ];
        }

        $index = 0;
        $transcript[] = $this->turn($flow, 0, $step, null);

        foreach ($answers as $answer) {
            $options = (array) ($step['options'] ?? []);
            $next = $this->nextStepFor($options, (string) $answer);

            if ($next === null) {
                $transcript[] = [
                    'step' => null,
                    'message' => null,
                    'answer' => (string) $answer,
                    'options' => [],
                    'matched' => false,
                ];

                break;
            }

            $step = $flow->step($next);

            if ($step === null) {
                break;
            }

            $index = $next;
            $transcript[] = $this->turn($flow, $index, $step, (string) $answer);

            if (((array) ($step['options'] ?? [])) === []) {
                break;
            }
        }

        return [
            'trigger_matches' => trim($message) === '' || $flow->matches($message, $this->matcher),
            'transcript' => $transcript,
            'warnings' => $this->warnings($flow),
        ];
    }

    /**
     * Problems a flow has before it is switched on.
     *
     * @return array<int, string>
     */
    public function warnings(AutomationFlow $flow): array
    {
        $warnings = [];
        $steps = (array) $flow->steps;
        $total = count($steps);

        if ($total === 0) {
            return [(string) __('Add at least one step.')];
        }

        $referenced = [];

        foreach ($steps as $index => $step) {
            $message = trim((string) ($step['message'] ?? ''));

            if ($message === '') {
                $warnings[] = __('Step :step has no message.', ['step' => $index + 1]);
            }

            if ($flow->platform === 'twitter' && mb_strlen($message) > 280) {
                $warnings[] = __('Step :step is longer than 280 characters, so it will be trimmed on Twitter.', ['step' => $index + 1]);
            }

            foreach ((array) ($step['options'] ?? []) as $option) {
                $next = (int) ($option['next'] ?? -1);

                if (trim((string) ($option['label'] ?? '')) === '') {
                    $warnings[] = __('Step :step has an option without a label.', ['step' => $index + 1]);
                }

                if ($next <= $index || $next >= $total) {
                    $warnings[] = __('An option on step :step points outside the flow.', ['step' => $index + 1]);
                }

                $referenced[$next] = true;
            }
        }

        for ($index = 1; $index < $total; $index++) {
            if (! isset($referenced[$index])) {
                $warnings[] = __('Step :step is never reached by an option.', ['step' => $index + 1]);
            }
        }

        return $warnings;
    }

    /**
     * Send one step and remember the next question when it has options.
     */
    private function sendStep(
        Profile $profile,
        AutomationFlow $flow,
        int $index,
        string $contact,
        ?string $name,
        ?string $replyTo,
        bool $commentReply,
        ?AutomationFlowSession $session = null,
        ?string $optionLabel = null,
    ): bool {
        $step = $flow->step($index);

        if ($step === null) {
            $session?->delete();

            return false;
        }

        $body = $this->render($flow, (string) ($step['message'] ?? ''), $name);

        if ($body === '') {
            $session?->delete();

            return false;
        }

        $blocked = app(AutomationGuard::class)->reason($profile, $flow->platform, $contact);

        if ($blocked !== null) {
            $session?->delete();

            app(AutomationLogger::class)->record($profile, $flow->platform, 'flow', AutomationActivity::STATUS_SKIPPED, [
                'trigger' => $flow->trigger,
                'contact' => $contact,
                'contact_name' => $name,
                'rule' => $flow->name,
                'flow_id' => $flow->id,
                'step_index' => $index,
                'option_label' => $optionLabel,
                'detail' => app(AutomationGuard::class)->explanation($blocked),
            ]);

            return false;
        }

        $delivered = $this->deliver($profile, $flow->platform, $contact, $body, $name, $replyTo, $commentReply);
        $options = (array) ($step['options'] ?? []);

        if ($delivered && $options !== [] && in_array($flow->platform, AutomationFlow::CONVERSATION_PLATFORMS, true)) {
            AutomationFlowSession::query()->updateOrCreate(
                [
                    'profile_id' => $profile->id,
                    'platform' => $flow->platform,
                    'contact' => $contact,
                ],
                [
                    'flow_id' => $flow->id,
                    'step_index' => $index,
                    'expires_at' => now()->addDay(),
                ],
            );
        } else {
            $session?->delete();
        }

        app(AutomationLogger::class)->record(
            $profile,
            $flow->platform,
            'flow',
            $delivered ? AutomationActivity::STATUS_SENT : AutomationActivity::STATUS_FAILED,
            [
                'trigger' => $flow->trigger,
                'contact' => $contact,
                'contact_name' => $name,
                'rule' => $flow->name,
                'flow_id' => $flow->id,
                'step_index' => $index,
                'option_label' => $optionLabel,
                'detail' => $delivered ? null : __(':platform is not connected.', ['platform' => Str::headline($flow->platform)]),
            ],
        );

        return $delivered;
    }

    /**
     * One simulated turn of the flow.
     *
     * @param  array<string, mixed>  $step
     * @return array<string, mixed>
     */
    private function turn(AutomationFlow $flow, int $index, array $step, ?string $answer): array
    {
        $options = [];

        foreach ((array) ($step['options'] ?? []) as $option) {
            $options[] = [
                'label' => (string) ($option['label'] ?? ''),
                'next' => (int) ($option['next'] ?? 0),
            ];
        }

        return [
            'step' => $index,
            'message' => $this->render($flow, (string) ($step['message'] ?? ''), null),
            'answer' => $answer,
            'options' => $options,
            'matched' => true,
        ];
    }

    /**
     * Find the step an answer points at, by option label or by its position.
     *
     * @param  array<int, array{label?: string, next?: int}>  $options
     */
    private function nextStepFor(array $options, string $body): ?int
    {
        $answer = Str::lower(trim($body));

        foreach (array_values($options) as $position => $option) {
            $label = Str::lower(trim((string) ($option['label'] ?? '')));

            if ($label !== '' && $label === $answer) {
                return (int) ($option['next'] ?? 0);
            }

            if ((string) ($position + 1) === $answer) {
                return (int) ($option['next'] ?? 0);
            }
        }

        return null;
    }

    /**
     * The label of the option the contact picked, if any.
     *
     * @param  array<int, array{label?: string, next?: int}>  $options
     */
    private function optionLabel(array $options, string $body): ?string
    {
        $answer = Str::lower(trim($body));

        foreach (array_values($options) as $position => $option) {
            $label = Str::lower(trim((string) ($option['label'] ?? '')));

            if (($label !== '' && $label === $answer) || (string) ($position + 1) === $answer) {
                return (string) ($option['label'] ?? '');
            }
        }

        return null;
    }

    /**
     * Send the rendered text through the platform.
     */
    private function deliver(
        Profile $profile,
        string $platform,
        string $contact,
        string $body,
        ?string $name,
        ?string $replyTo,
        bool $commentReply,
    ): bool {
        if ($contact === '') {
            return false;
        }

        return match ($platform) {
            'facebook' => $this->deliverFacebook($profile, $contact, $body, $name, $replyTo, $commentReply),
            'instagram' => $this->deliverInstagram($profile, $contact, $body, $name, $replyTo, $commentReply),
            'twitter' => $this->deliverTwitter($profile, $body, $replyTo),
            default => false,
        };
    }

    private function deliverFacebook(Profile $profile, string $contact, string $body, ?string $name, ?string $replyTo, bool $commentReply): bool
    {
        $client = app(FacebookClient::class);

        $message = $commentReply && filled($replyTo)
            ? $client->replyToComment($profile, (string) $replyTo, $body, $contact, $name)
            : $client->sendText($profile, $contact, $body, $name);

        return $message instanceof FacebookMessage && $message->wasSent();
    }

    private function deliverInstagram(Profile $profile, string $contact, string $body, ?string $name, ?string $replyTo, bool $commentReply): bool
    {
        $client = app(InstagramClient::class);

        $message = $commentReply && filled($replyTo)
            ? $client->replyToComment($profile, (string) $replyTo, $body, $contact, $name)
            : $client->sendText($profile, $contact, $body, $name);

        return $message instanceof InstagramMessage && $message->wasSent();
    }

    private function deliverTwitter(Profile $profile, string $body, ?string $replyTo): bool
    {
        $result = app(TwitterClient::class)->createTweet($profile, Str::limit($body, 280), $replyTo);

        if (! ($result['ok'] ?? false)) {
            return false;
        }

        $profile->twitterPosts()->create([
            'body' => Str::limit($body, 280),
            'status' => 'published',
            'published_at' => now(),
            'external_id' => $result['id'],
            'meta' => $result['data'],
        ]);

        return true;
    }

    /**
     * Replace the placeholders a flow can use.
     */
    private function render(AutomationFlow $flow, string $message, ?string $name): string
    {
        $profile = $flow->profile;
        $account = $profile?->user;

        return trim(strtr($message, [
            '{customer}' => $name ?: __('there'),
            '{username}' => $name ?: __('there'),
            '{page}' => $account?->facebook_page_name ?: (string) $profile?->restaurantName(),
            '{account}' => $account?->instagram_username
                ?: ($account?->twitter_username ? '@'.$account->twitter_username : (string) $profile?->restaurantName()),
        ]));
    }
}
