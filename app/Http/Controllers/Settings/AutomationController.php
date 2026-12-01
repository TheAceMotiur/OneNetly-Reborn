<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AutomationController extends Controller
{
    /**
     * Show the cross-channel automation actions.
     */
    public function edit(Request $request): Response
    {
        $profile = $request->user()->workspaceProfile();

        return Inertia::render('settings/Automations', [
            'settings' => [
                'lead_capture' => (bool) $profile->automation_lead_capture,
                'notify_email' => (bool) $profile->automation_notify_email,
                'webhook_url' => $profile->automation_webhook_url,
                'workspace' => $profile->restaurantName(),
            ],
        ]);
    }

    /**
     * Save the automation actions.
     */
    public function update(Request $request): RedirectResponse
    {
        $profile = $request->user()->workspaceProfile();

        $data = $request->validate([
            'lead_capture' => ['required', 'boolean'],
            'notify_email' => ['required', 'boolean'],
            'webhook_url' => ['nullable', 'string', 'max:500', 'url:http,https'],
        ]);

        $profile->update([
            'automation_lead_capture' => (bool) $data['lead_capture'],
            'automation_notify_email' => (bool) $data['notify_email'],
            'automation_webhook_url' => filled($data['webhook_url'] ?? null) ? $data['webhook_url'] : null,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Automation actions saved.'),
        ]);

        return back();
    }
}
