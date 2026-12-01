<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppApiKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ApiKeyController extends Controller
{
    /**
     * Issue a new API key and show the plain token once.
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'scopes' => ['sometimes', 'array', 'min:1'],
            'scopes.*' => [Rule::in(WhatsAppApiKey::SCOPES)],
        ]);

        $issued = WhatsAppApiKey::issue($profile, $data['name'], $data['scopes'] ?? null);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('API key created. Copy it now, it is only shown once: :token', [
                'token' => $issued['token'],
            ]),
        ]);

        return back();
    }

    /**
     * Revoke an API key.
     */
    public function destroy(Request $request, WhatsAppApiKey $apiKey): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($apiKey->profile_id === $profile->id, 404);

        $apiKey->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('API key revoked.')]);

        return back();
    }
}
