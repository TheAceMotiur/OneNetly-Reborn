<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AiCredentialController extends Controller
{
    /**
     * Add a key to the end of the rotation.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'provider' => ['required', 'string', 'in:google,openrouter'],
            'label' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:120'],
            'api_key' => ['required', 'string', 'max:255'],
        ]);

        AiCredential::query()->create([
            ...$data,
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
