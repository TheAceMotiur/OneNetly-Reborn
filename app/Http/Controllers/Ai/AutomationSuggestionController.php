<?php

namespace App\Http\Controllers\Ai;

use App\Enums\AiFeature;
use App\Http\Controllers\Controller;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiNotConfigured;
use App\Services\Ai\AiQuota;
use App\Services\Ai\AiRequestFailed;
use App\Support\Ai\KnowledgeRetriever;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AutomationSuggestionController extends Controller
{
    /**
     * Propose keyword rules from the questions customers actually ask.
     */
    public function __invoke(
        Request $request,
        AiAssistant $assistant,
        AiQuota $quota,
        KnowledgeRetriever $retriever,
    ): JsonResponse {
        $account = $this->automationAccount($request);
        $profile = $account->workspaceProfile();

        if (! $assistant->enabled()) {
            return response()->json([
                'message' => __('The AI assistant is not available yet.'),
            ], 503);
        }

        if (! $account->is_admin) {
            if ($quota->budgetExceeded()) {
                return response()->json([
                    'message' => __('The monthly AI budget has been reached.'),
                    'usage' => $quota->snapshot($account),
                ], 429);
            }

            if (! $quota->allows($account)) {
                return response()->json([
                    'message' => __('You have reached today’s AI limit. It resets tomorrow.'),
                    'usage' => $quota->snapshot($account),
                ], 429);
            }
        }

        $questions = $profile->whatsappMessages()
            ->where('direction', 'inbound')
            ->whereNotNull('body')
            ->latest('id')
            ->limit(120)
            ->pluck('body')
            ->filter(fn ($body): bool => is_string($body) && trim($body) !== '')
            ->unique()
            ->take(40)
            ->implode("\n- ");

        if (trim($questions) === '') {
            return response()->json([
                'message' => __('No inbound messages yet. Suggestions appear once customers start asking questions.'),
                'suggestions' => [],
            ]);
        }

        $context = [
            'business' => $profile->restaurantName(),
            'about' => (string) $profile->bio,
            'customer_questions' => '- '.Str::limit($questions, 3500),
            ...$retriever->contextFor($account, $questions),
        ];

        $started = microtime(true);

        try {
            $reply = $assistant->generate(
                AiFeature::AutomationSuggestions,
                $context,
                'Propose keyword rules that answer the most common questions below.',
                $account,
            );
        } catch (AiNotConfigured) {
            return response()->json(['message' => __('The AI assistant is not available yet.')], 503);
        } catch (AiRequestFailed $exception) {
            report($exception);

            $quota->recordFailure(
                $account,
                AiFeature::AutomationSuggestions,
                $exception->getMessage(),
                'Suggest keyword rules',
                (int) round((microtime(true) - $started) * 1000),
            );

            return response()->json([
                'message' => __('The AI provider could not answer. Try again in a moment.'),
            ], 502);
        }

        $quota->record(
            $account,
            AiFeature::AutomationSuggestions,
            $reply,
            'Suggest keyword rules',
            (int) round((microtime(true) - $started) * 1000),
        );

        return response()->json([
            'suggestions' => $reply->suggestions,
            'usage' => $quota->snapshot($account),
        ]);
    }
}
