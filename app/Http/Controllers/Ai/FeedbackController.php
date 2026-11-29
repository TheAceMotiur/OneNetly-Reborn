<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Models\AiUsage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    /**
     * Mark a generated draft as kept or discarded.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'usage_id' => ['required', 'integer'],
            'accepted' => ['required', 'boolean'],
        ]);

        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $usage = AiUsage::query()
            ->whereKey($data['usage_id'])
            ->where('user_id', $user->id)
            ->first();

        abort_unless($usage instanceof AiUsage, 404);

        $usage->update([
            'accepted_at' => (bool) $data['accepted'] ? now() : null,
        ]);

        return response()->json([
            'accepted' => $usage->accepted_at !== null,
        ]);
    }
}
