<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Models\AiCredential;
use App\Models\AiUsage;
use App\Models\User;
use App\Services\SettingsService;
use App\Support\Ai\CampaignLint;
use App\Support\Ai\KnowledgeRetriever;
use App\Support\Ai\PromptGuard;
use Generator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The single entry point for AI writing features.
 *
 * It resolves the configured providers, layers the workspace voice and language
 * onto the feature prompt, retries once, falls back to the second provider, and
 * normalises the answer for the frontend.
 */
class AiAssistant
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly PromptGuard $guard,
        private readonly CampaignLint $lint,
        private readonly KnowledgeRetriever $retriever,
    ) {}

    /**
     * The credential behind each provider instance, keyed by object id.
     *
     * @var array<int, AiCredential>
     */
    private array $credentialByProvider = [];

    /**
     * Whether any key has ever been saved, including cooling-down ones.
     */
    private ?bool $hasCredentials = null;

    /**
     * Determine whether an administrator has enabled and keyed the assistant.
     */
    public function enabled(): bool
    {
        return $this->settings->bool('ai_enabled') && $this->configured();
    }

    /**
     * The providers in call order, skipping keys that are cooling down.
     *
     * When keys are listed they replace the two legacy key settings. Otherwise
     * the selected provider is still tried first, then the other one.
     *
     * @return list<AiProvider>
     */
    public function providers(): array
    {
        $this->credentialByProvider = [];

        if ($this->hasCredentials()) {
            $providers = [];

            foreach (AiCredential::query()->ordered()->get() as $credential) {
                if ($credential->isFrozen()) {
                    continue;
                }

                $provider = $this->fromCredential($credential);

                if ($provider instanceof AiProvider) {
                    $providers[] = $provider;
                }
            }

            return $providers;
        }

        $selected = (string) $this->settings->get('ai_provider', 'google');
        $order = $selected === 'openrouter' ? ['openrouter', 'google'] : ['google', 'openrouter'];

        $providers = [];

        foreach ($order as $key) {
            $provider = $key === 'openrouter' ? $this->openRouter() : $this->google();

            if ($provider instanceof AiProvider) {
                $providers[] = $provider;
            }
        }

        return $providers;
    }

    /**
     * The provider tried first, or null when no key is available.
     */
    public function primaryProvider(): ?AiProvider
    {
        return $this->providers()[0] ?? null;
    }

    /**
     * Whether at least one key setting or credential exists.
     */
    private function configured(): bool
    {
        if ($this->hasCredentials()) {
            return true;
        }

        return trim((string) $this->settings->get('google_ai_api_key')) !== ''
            || trim((string) $this->settings->get('openrouter_api_key')) !== '';
    }

    /**
     * Whether any credential row exists, cooling down or not.
     */
    private function hasCredentials(): bool
    {
        return $this->hasCredentials ??= AiCredential::query()->exists();
    }

    /**
     * Generate a normalised reply for one feature.
     *
     * @param  array<string, string>  $context
     *
     * @throws AiNotConfigured
     * @throws AiRequestFailed
     */
    public function generate(AiFeature $feature, array $context, string $instruction, ?User $user = null): AiReply
    {
        $providers = $this->providers();

        if ($providers === []) {
            if ($this->configured()) {
                throw new AiRequestFailed(
                    __('Every AI key is cooling down after reaching its provider quota.'),
                    429,
                    null,
                    true,
                );
            }

            throw new AiNotConfigured(__('The AI assistant is not configured.'));
        }

        $context = $this->withBusinessFacts($feature, $context, $instruction, $user);

        [$system, $prompt] = $this->prompts($feature, $context, $instruction, $user);

        $cacheKey = $feature->isCacheable() ? 'ai:reply:'.$this->cacheSignature($providers, $system, $prompt) : null;

        if ($cacheKey !== null) {
            $cached = Cache::get($cacheKey);

            if (is_array($cached)) {
                return AiReply::fromArray($cached);
            }
        }

        $last = null;

        foreach ($providers as $provider) {
            for ($attempt = 1; $attempt <= 2; $attempt++) {
                try {
                    $completion = $provider->generate($system, $prompt, $feature->maxOutputTokens());
                    $reply = $this->interpret($feature, $completion);

                    $this->markUsed($provider);

                    if ($cacheKey !== null) {
                        Cache::put($cacheKey, $reply->toArray(), now()->addMinutes(10));
                    }

                    return $reply;
                } catch (AiRequestFailed $exception) {
                    $last = $exception;

                    // A depleted key sleeps for a day; the next key answers
                    // instead of retrying the same exhausted one.
                    if ($this->recordFailure($provider, $exception)) {
                        break;
                    }

                    if (! $this->retryable($exception) || $attempt === 2) {
                        break;
                    }

                    usleep(150000);
                }
            }
        }

        throw $last ?? new AiRequestFailed(__('The AI provider could not answer.'));
    }

    /**
     * Stream deltas using one provider, with the same prompt as generate().
     *
     * @param  array<string, string>  $context
     * @return Generator<int, string>
     */
    public function stream(AiProvider $provider, AiFeature $feature, array $context, string $instruction, ?User $user = null): Generator
    {
        $context = $this->withBusinessFacts($feature, $context, $instruction, $user);

        [$system, $prompt] = $this->prompts($feature, $context, $instruction, $user);

        try {
            yield from $provider->stream($system, $prompt, $feature->maxOutputTokens());
        } catch (AiRequestFailed $exception) {
            $this->recordFailure($provider, $exception);

            throw $exception;
        }
    }

    /**
     * Turn streamed or cached raw text into a normalised reply.
     */
    public function replyFromRaw(AiFeature $feature, string $raw, AiProvider $provider): AiReply
    {
        $completion = new AiCompletion(
            text: $raw,
            provider: $provider->key(),
            model: $provider->model(),
            inputTokens: (int) ceil(mb_strlen($raw) / 4),
            outputTokens: (int) ceil(mb_strlen($raw) / 4),
        );

        return $this->interpret($feature, $completion);
    }

    /**
     * Build the system instruction and user prompt for one request.
     *
     * @param  array<string, string>  $context
     * @return array{0: string, 1: string}
     */
    public function prompts(AiFeature $feature, array $context, string $instruction, ?User $user = null): array
    {
        $system = $feature->systemPrompt();

        $voice = trim((string) $this->settings->get('ai_brand_voice'));

        if ($voice !== '') {
            $system .= "\nBrand voice: ".Str::limit($voice, 600);
        }

        $banned = trim((string) $this->settings->get('ai_banned_claims'));

        if ($banned !== '') {
            $system .= "\nNever mention or promise: ".Str::limit($banned, 400).'.';
        }

        $system .= "\n".$this->languageInstruction($feature, $context);

        if ($feature->needsUntrustedGuard()) {
            $system .= "\n".$this->guard->guardInstruction();
        }

        $examples = $this->examples($feature, $user);

        if ($examples !== []) {
            $system .= "\nCopy kept by this workspace before (match the tone, not the content):\n"
                .implode("\n---\n", $examples);
        }

        $prompt = $this->guard->prompt(
            $instruction,
            Arr::except($context, ['locale', 'language', 'target_language', 'target_language_name']),
        );

        return [$system, $prompt];
    }

    /**
     * Turn a provider completion into the reply shape the feature needs.
     */
    private function interpret(AiFeature $feature, AiCompletion $completion): AiReply
    {
        $text = trim($completion->text);

        if ($feature === AiFeature::EmailCampaign) {
            return $this->campaignReply($text, $completion);
        }

        if ($feature === AiFeature::AutomationSuggestions) {
            return new AiReply(
                text: '',
                suggestions: $this->parseSuggestions($text),
                provider: $completion->provider,
                model: $completion->model,
                inputTokens: $completion->inputTokens,
                outputTokens: $completion->outputTokens,
            );
        }

        return new AiReply(
            text: $text,
            provider: $completion->provider,
            model: $completion->model,
            inputTokens: $completion->inputTokens,
            outputTokens: $completion->outputTokens,
        );
    }

    /**
     * Parse an email draft into subject variants, body and lint warnings.
     */
    private function campaignReply(string $raw, AiCompletion $completion): AiReply
    {
        $decoded = json_decode($this->jsonPayload($raw), true);

        $subjects = [];
        $body = '';
        $cta = null;

        if (is_array($decoded)) {
            $candidates = $decoded['subjects'] ?? [$decoded['subject'] ?? ''];

            /** @var array<int, mixed> $candidates */
            foreach (array_slice((array) $candidates, 0, 3) as $candidate) {
                if (is_string($candidate) && trim($candidate) !== '') {
                    $subjects[] = trim($candidate);
                }
            }

            $body = trim((string) ($decoded['body'] ?? ''));
            $cta = is_string($decoded['cta'] ?? null) ? trim((string) $decoded['cta']) : null;
        }

        if ($body === '') {
            [$subject, $body] = $this->legacyEmail($raw);

            if (is_string($subject) && $subject !== '') {
                $subjects = [$subject];
            }
        }

        $subject = $subjects[0] ?? null;

        return new AiReply(
            text: $body,
            subject: $subject,
            subjects: $subjects,
            cta: $cta,
            lint: $this->lint->inspect($subject, $body),
            provider: $completion->provider,
            model: $completion->model,
            inputTokens: $completion->inputTokens,
            outputTokens: $completion->outputTokens,
        );
    }

    /**
     * Parse proposed keyword rules, tolerating fences and stray prose.
     *
     * @return list<array{name: string, keywords: string, message: string, match_mode: string, priority: int}>
     */
    private function parseSuggestions(string $raw): array
    {
        $decoded = json_decode($this->jsonPayload($raw), true);

        if (! is_array($decoded)) {
            return [];
        }

        $rules = $decoded['rules'] ?? $decoded;

        if (! is_array($rules)) {
            return [];
        }

        $suggestions = [];

        foreach (array_slice($rules, 0, 5) as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $keywords = $rule['keywords'] ?? '';

            if (is_array($keywords)) {
                $keywords = implode(', ', array_filter($keywords, 'is_string'));
            }

            $name = trim((string) ($rule['name'] ?? ''));
            $message = trim((string) ($rule['message'] ?? ''));

            if ($name === '' || $message === '' || ! is_string($keywords) || trim($keywords) === '') {
                continue;
            }

            $mode = (string) ($rule['match_mode'] ?? 'contains');

            $suggestions[] = [
                'name' => Str::limit($name, 80, ''),
                'keywords' => Str::limit(trim($keywords), 200, ''),
                'message' => Str::limit($message, 1000, ''),
                'match_mode' => in_array($mode, ['contains', 'starts_with', 'exact'], true) ? $mode : 'contains',
                'priority' => max(0, min(100, (int) ($rule['priority'] ?? 0))),
            ];
        }

        return $suggestions;
    }

    /**
     * Split a plain "Subject:" draft from models that ignore the JSON request.
     *
     * @return array{0: string|null, 1: string}
     */
    private function legacyEmail(string $raw): array
    {
        $subject = null;
        $body = $raw;

        if (preg_match('/^\s*subject\s*:\s*(.+)$/im', $raw, $matches, PREG_OFFSET_CAPTURE) === 1) {
            $subject = trim($matches[1][0]);
            $body = trim(substr($raw, $matches[0][1] + strlen($matches[0][0])));
        }

        $body = trim((string) preg_replace('/^(body|message)\s*:\s*/i', '', $body));

        return [$subject === '' ? null : $subject, $body === '' ? $raw : $body];
    }

    /**
     * Strip code fences and surrounding prose from a JSON answer.
     */
    private function jsonPayload(string $text): string
    {
        $text = trim($text);

        if (preg_match('/```(?:json)?\s*(.+?)```/s', $text, $matches) === 1) {
            $text = trim($matches[1]);
        }

        $brace = strpos($text, '{');
        $bracket = strpos($text, '[');

        if ($bracket !== false && ($brace === false || $bracket < $brace)) {
            $end = strrpos($text, ']');

            return $end === false ? $text : substr($text, $bracket, $end - $bracket + 1);
        }

        if ($brace !== false) {
            $end = strrpos($text, '}');

            return $end === false ? $text : substr($text, $brace, $end - $brace + 1);
        }

        return $text;
    }

    /**
     * The language rule added to every system prompt.
     *
     * @param  array<string, string>  $context
     */
    private function languageInstruction(AiFeature $feature, array $context): string
    {
        /** @var array<string, string> $locales */
        $locales = (array) config('app.supported_locales', ['en' => 'English']);
        $target = (string) ($context['target_language'] ?? '');

        if ($target !== '' && isset($locales[$target])) {
            return 'Write in '.$locales[$target].' ('.$target.').';
        }

        if ($feature === AiFeature::InboxReply || $feature === AiFeature::AutomationReply) {
            return 'Write in the same language as the customer message.';
        }

        $locale = (string) app()->getLocale();
        $name = $locales[$locale] ?? ($locale === 'en' ? 'English' : $locale);

        return 'Write in '.$name.' ('.$locale.').';
    }

    /**
     * A few drafts this workspace accepted before, for tone matching.
     *
     * @return list<string>
     */
    private function examples(AiFeature $feature, ?User $user): array
    {
        if (! $user instanceof User || ! $feature->isCacheable()) {
            return [];
        }

        return AiUsage::query()
            ->where('user_id', $user->id)
            ->where('feature', $feature->value)
            ->whereNotNull('accepted_at')
            ->whereNotNull('output_excerpt')
            ->latest('id')
            ->limit(3)
            ->pluck('output_excerpt')
            ->filter(fn ($value): bool => is_string($value) && trim($value) !== '')
            ->map(fn (string $value): string => Str::limit($value, 700))
            ->values()
            ->all();
    }

    /**
     * Ground inbox replies in the workspace's saved business facts.
     *
     * @param  array<string, string>  $context
     * @return array<string, string>
     */
    private function withBusinessFacts(AiFeature $feature, array $context, string $instruction, ?User $user): array
    {
        if ($feature !== AiFeature::InboxReply || ! $user instanceof User || isset($context['business_facts'])) {
            return $context;
        }

        $question = $instruction.' '.($context['customer_message'] ?? $context['message'] ?? '');

        return [...$context, ...$this->retriever->contextFor($user, $question)];
    }

    /**
     * The cache key for one prompt and provider set.
     *
     * @param  list<AiProvider>  $providers
     */
    private function cacheSignature(array $providers, string $system, string $prompt): string
    {
        $models = implode(',', array_map(
            fn (AiProvider $provider): string => $provider->key().':'.$provider->model(),
            $providers,
        ));

        return sha1($models.'|'.$system.'|'.$prompt);
    }

    /**
     * Whether a failed request is worth retrying once.
     */
    private function retryable(AiRequestFailed $exception): bool
    {
        $status = $exception->providerStatus();

        return $status === null || $status === 429 || $status >= 500;
    }

    /**
     * Record a failure and freeze the key when its provider quota is gone.
     *
     * @return bool whether the key was frozen, which ends its retries.
     */
    private function recordFailure(AiProvider $provider, AiRequestFailed $exception): bool
    {
        $credential = $this->credentialByProvider[spl_object_id($provider)] ?? null;

        if (! $credential instanceof AiCredential) {
            return false;
        }

        $detail = trim((string) ($exception->detail() ?? $exception->getMessage()));

        if ($exception->quotaExhausted()) {
            $credential->freeze(__('Out of provider quota or billing limit.'), $detail);

            return true;
        }

        $credential->forceFill([
            'last_error' => $detail === '' ? null : Str::limit($detail, 1000),
        ])->save();

        return false;
    }

    /**
     * Mark the key that just answered.
     */
    private function markUsed(AiProvider $provider): void
    {
        $credential = $this->credentialByProvider[spl_object_id($provider)] ?? null;

        if ($credential instanceof AiCredential) {
            $credential->forceFill([
                'last_used_at' => now(),
                'last_error' => null,
            ])->save();
        }
    }

    /**
     * Build a provider from one saved key.
     */
    private function fromCredential(AiCredential $credential): ?AiProvider
    {
        $key = trim((string) $credential->api_key);

        if ($key === '') {
            return null;
        }

        $provider = match ($credential->provider) {
            'google' => new GoogleAiStudio(
                $key,
                $credential->model ?: 'gemini-2.5-flash',
            ),
            'openrouter' => new OpenRouter(
                $key,
                $credential->model ?: 'google/gemini-2.5-flash',
                (string) config('app.url'),
                (string) $this->settings->get('site_name', config('app.name')),
            ),
            default => null,
        };

        if ($provider instanceof AiProvider) {
            $this->credentialByProvider[spl_object_id($provider)] = $credential;
        }

        return $provider;
    }

    /**
     * Build the Google AI Studio provider when its key is present.
     */
    private function google(): ?AiProvider
    {
        $key = trim((string) $this->settings->get('google_ai_api_key'));

        if ($key === '') {
            return null;
        }

        $model = trim((string) $this->settings->get('google_ai_model'));

        return new GoogleAiStudio($key, $model !== '' ? $model : 'gemini-2.5-flash');
    }

    /**
     * Build the OpenRouter provider when its key is present.
     */
    private function openRouter(): ?AiProvider
    {
        $key = trim((string) $this->settings->get('openrouter_api_key'));

        if ($key === '') {
            return null;
        }

        $model = trim((string) $this->settings->get('openrouter_model'));

        return new OpenRouter(
            $key,
            $model !== '' ? $model : 'google/gemini-2.5-flash',
            (string) config('app.url'),
            (string) $this->settings->get('site_name', config('app.name')),
        );
    }
}
