<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiCredential;
use App\Services\Ai\AiRequestFailed;
use App\Services\Ai\GoogleAiStudio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AiCredentialController extends Controller
{
    /**
     * Ask Google which Gemini models one API key may use.
     */
    public function models(Request $request): JsonResponse
    {
        $data = $request->validate([
            'api_key' => ['required', 'string', 'max:255'],
        ]);

        try {
            $models = GoogleAiStudio::availableModels($data['api_key']);
        } catch (AiRequestFailed $exception) {
            $status = $exception->providerStatus();

            return response()->json([
                'message' => $status === 400 || $status === 403
                    ? __('Google rejected that API key. Check it in Google AI Studio and try again.')
                    : __('Google could not be reached. Try again in a moment.'),
            ], 422);
        }

        if ($models === []) {
            return response()->json([
                'message' => __('That key has no Gemini models available for text generation.'),
            ], 422);
        }

        return response()->json(['models' => $models]);
    }

    /**
     * Add a key and its selected models to the end of the rotation.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:80'],
            'models' => ['required', 'array', 'min:1', 'max:50'],
            'models.*' => ['required', 'string', 'max:120'],
            'api_key' => ['required', 'string', 'max:255'],
        ]);

        $models = array_values(array_unique(array_map(
            fn (string $model): string => trim($model),
            $data['models'],
        )));

        AiCredential::query()->create([
            'provider' => 'google',
            'label' => $data['label'] ?? null,
            'model' => $models[0],
            'models' => $models,
            'api_key' => $data['api_key'],
            'position' => (int) AiCredential::query()->max('position') + 1,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Key added to the rotation.'),
        ]);

        return back();
    }

    /**
     * Move a key one place earlier or later in the rotation.
     */
    public function move(Request $request, AiCredential $credential): RedirectResponse
    {
        $direction = $request->validate([
            'direction' => ['required', 'string', 'in:up,down'],
        ])['direction'];

        $ids = AiCredential::query()->ordered()->pluck('id')->all();
        $index = array_search($credential->id, $ids, true);

        if ($index === false) {
            return back();
        }

        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($target < 0 || $target >= count($ids)) {
            return back();
        }

        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

        foreach ($ids as $position => $id) {
            AiCredential::query()->whereKey($id)->update(['position' => $position]);
        }

        return back();
    }

    /**
     * End a quota cooldown early.
     */
    public function unfreeze(AiCredential $credential): RedirectResponse
    {
        $credential->unfreeze();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('The key is back in rotation.'),
        ]);

        return back();
    }

    /**
     * Remove a key from the rotation.
     */
    public function destroy(AiCredential $credential): RedirectResponse
    {
        $credential->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Key removed.'),
        ]);

        return back();
    }
}
