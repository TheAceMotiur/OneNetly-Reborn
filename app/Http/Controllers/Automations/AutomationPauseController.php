<?php

namespace App\Http\Controllers\Automations;

use App\Http\Controllers\Controller;
use App\Models\AutomationPause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AutomationPauseController extends Controller
{
    /**
     * The channels that can be paused.
     *
     * @var list<string>
     */
    private const PLATFORMS = ['facebook', 'instagram', 'twitter', 'whatsapp'];

    /**
     * Pause or resume every automation on one channel.
     */
    public function update(Request $request): RedirectResponse
    {
        $platform = $this->platform($request);
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'paused' => ['required', 'boolean'],
        ]);

        $paused = (bool) $data['paused'];

        $profile->update([$platform.'_automations_paused' => $paused]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $paused
                ? __(':platform automations are paused. Nothing is sent until you resume.', ['platform' => Str::headline($platform)])
                : __(':platform automations are running again.', ['platform' => Str::headline($platform)]),
        ]);

        return back();
    }

    /**
     * Hand a conversation back to the automations.
     */
    public function resume(Request $request): RedirectResponse
    {
        $platform = $this->platform($request);
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'contact' => ['required', 'string', 'max:120'],
        ]);

        AutomationPause::query()
            ->where('profile_id', $profile->id)
            ->where('platform', $platform)
            ->where('contact', $data['contact'])
            ->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Automations resumed for this conversation.'),
        ]);

        return back();
    }

    /**
     * The channel comes from the route name, never from the request body.
     */
    private function platform(Request $request): string
    {
        $route = (string) $request->route()?->getName();
        $platform = str_contains($route, '.') ? (string) strstr($route, '.', true) : '';

        abort_unless(in_array($platform, self::PLATFORMS, true), 404);

        return $platform;
    }
}
