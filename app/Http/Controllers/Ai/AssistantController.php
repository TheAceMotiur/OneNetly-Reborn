<?php

namespace App\Http\Controllers\Ai;

use App\Enums\AiFeature;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiNotConfigured;
use App\Services\Ai\AiQuota;
use App\Services\Ai\AiRequestFailed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AssistantController extends Controller
{
    /**
     * Generate copy for one writing feature.
     */
    public function __invoke(Request $request, AiAssistant $assistant, AiQuota $quota): JsonResponse
    {
        $data = $this->validated($request);
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        if (! $assistant->enabled()) {
            return response()->json([
                'message' => __('The AI assistant is not available yet.'),
            ], 503);
        }

        $blocked = $this->blocked($user, $quota);

        if ($blocked instanceof JsonResponse) {
            return $blocked;
        }

        $idempotencyKey = $this->idempotencyKey($request, $user);

        if ($idempotencyKey !== null) {
            $stored = Cache::get($idempotencyKey);

            if (is_array($stored)) {
                return response()->json($stored);
            }
        }

        $feature = AiFeature::from($data['feature']);
        $started = microtime(true);

        try {
            $reply = $assistant->generate($feature, $this->context($data), $data['instruction'], $user);
        } catch (AiNotConfigured) {
            return response()->json([
                'message' => __('The AI assistant is not available yet.'),
            ], 503);
        } catch (AiRequestFailed $exception) {
            report($exception);

            $quota->recordFailure(
                $user,
                $feature,
                $exception->getMessage(),
                $data['instruction'],
                $this->elapsed($started),
            );

            $exhausted = $exception->quotaExhausted();

            return response()->json([
                'message' => $exhausted
                    ? __('Every AI key reached its provider quota. The next one unlocks within 24 hours, or add another key in Admin → Settings.')
                    : __('The AI provider could not answer. Check the key and model in Admin → Settings.'),
            ], $exhausted ? 429 : 502);
        }

        $usage = $quota->record($user, $feature, $reply, $data['instruction'], $this->elapsed($started));

        $payload = [
            ...$reply->toArray(),
            'usage' => $quota->snapshot($user),
            'usage_id' => $usage->id,
        ];

        if ($idempotencyKey !== null) {
            Cache::put($idempotencyKey, $payload, now()->addMinutes(10));
        }

        return response()->json($payload);
    }

    /**
     * Stream a reply with server-sent events so the panel fills as it writes.
     */
    public function stream(Request $request, AiAssistant $assistant, AiQuota $quota): StreamedResponse|JsonResponse
    {
        $data = $this->validated($request);
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json(['message' => __('Unauthorized.')], 403);
        }

        if (! $assistant->enabled()) {
            return response()->json([
                'message' => __('The AI assistant is not available yet.'),
            ], 503);
        }

        $blocked = $this->blocked($user, $quota);

        if ($blocked instanceof JsonResponse) {
            return $blocked;
        }

        $provider = $assistant->primaryProvider();

        if ($provider === null) {
            if ($assistant->enabled()) {
                return response()->json([
                    'message' => __('Every AI key is cooling down after reaching its provider quota.'),
                ], 429);
            }

            return response()->json([
                'message' => __('The AI assistant is not available yet.'),
            ], 503);
        }

        $feature = AiFeature::from($data['feature']);
        $context = $this->context($data);
        $instruction = $data['instruction'];

        return response()->stream(function () use ($assistant, $quota, $user, $feature, $provider, $context, $instruction): void {
            $started = microtime(true);
            $raw = '';

            $send = function (string $event, array $payload): void {
                echo 'event: '.$event."\n".'data: '.json_encode($payload, JSON_UNESCAPED_UNICODE)."\n\n";

                if (! app()->runningUnitTests() && ob_get_level() > 0) {
                    @ob_flush();
                }

                flush();
            };

            try {
                foreach ($assistant->stream($provider, $feature, $context, $instruction, $user) as $delta) {
                    $raw .= $delta;
                    $send('delta', ['text' => $delta]);
                }

                $reply = $assistant->replyFromRaw($feature, $raw, $provider);
                $usage = $quota->record($user, $feature, $reply, $instruction, $this->elapsed($started));

                $send('done', [
                    ...$reply->toArray(),
                    'usage' => $quota->snapshot($user),
                    'usage_id' => $usage->id,
                ]);
            } catch (Throwable $exception) {
                report($exception);

                $quota->recordFailure(
                    $user,
                    $feature,
                    $exception->getMessage(),
                    $instruction,
                    $this->elapsed($started),
                    $provider->key(),
                );

                $send('error', [
                    'message' => $exception instanceof AiRequestFailed && $exception->quotaExhausted()
                        ? __('This key reached its provider quota and is cooling down. Try again, or add another key in Admin → Settings.')
                        : __('The AI provider could not answer. Check the key and model in Admin → Settings.'),
                ]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Validate the shared request shape.
     *
     * @return array{feature: string, instruction: string, context?: array<string, string|null>}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'feature' => ['required', Rule::enum(AiFeature::class)],
            'instruction' => ['required', 'string', 'max:1000'],
            'context' => ['sometimes', 'array', 'max:10'],
            'context.*' => ['nullable', 'string', 'max:1500'],
        ]);
    }

    /**
     * The non-empty context the feature receives.
     *
     * @param  array{feature: string, instruction: string, context?: array<string, string|null>}  $data
     * @return array<string, string>
     */
    private function context(array $data): array
    {
        return array_filter(
            $data['context'] ?? [],
            fn ($value): bool => is_string($value) && trim($value) !== '',
        );
    }

    /**
     * The response that stops a request before it reaches the provider.
     */
    private function blocked(User $user, AiQuota $quota): ?JsonResponse
    {
        if ($user->is_admin) {
            return null;
        }

        if ($quota->budgetExceeded()) {
            return response()->json([
                'message' => __('The monthly AI budget has been reached. Ask the administrator to raise it.'),
                'usage' => $quota->snapshot($user),
            ], 429);
        }

        if (! $quota->allows($user)) {
            return response()->json([
                'message' => __('You have reached today’s AI limit. It resets tomorrow.'),
                'usage' => $quota->snapshot($user),
            ], 429);
        }

        return null;
    }

    /**
     * An optional key that makes retries return the first answer.
     */
    private function idempotencyKey(Request $request, User $user): ?string
    {
        $key = trim((string) $request->header('Idempotency-Key'));

        return $key === '' ? null : 'ai:idempotency:'.$user->id.':'.sha1($key);
    }

    /**
     * Milliseconds elapsed since a start time.
     */
    private function elapsed(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }
}
