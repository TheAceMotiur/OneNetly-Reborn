<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppTag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TagController extends Controller
{
    /**
     * Create a label for conversations.
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:40',
                Rule::unique('whatsapp_tags', 'name')->where('profile_id', $profile->id),
            ],
        ]);

        $profile->whatsappTags()->create(['name' => $data['name']]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tag created.')]);

        return back();
    }

    /**
     * Delete a label and remove it from every conversation.
     */
    public function destroy(Request $request, WhatsAppTag $tag): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($tag->profile_id === $profile->id, 404);

        $tag->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tag deleted.')]);

        return back();
    }
}
