<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppSavedReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SavedReplyController extends Controller
{
    /**
     * Save a new reply snippet.
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:60'],
            'body' => ['required', 'string', 'max:4000'],
        ]);

        $profile->whatsappSavedReplies()->create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved reply created.')]);

        return back();
    }

    /**
     * Update a reply snippet.
     */
    public function update(Request $request, WhatsAppSavedReply $savedReply): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($savedReply->profile_id === $profile->id, 404);

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:60'],
            'body' => ['sometimes', 'required', 'string', 'max:4000'],
        ]);

        $savedReply->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved reply updated.')]);

        return back();
    }

    /**
     * Delete a reply snippet.
     */
    public function destroy(Request $request, WhatsAppSavedReply $savedReply): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($savedReply->profile_id === $profile->id, 404);

        $savedReply->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved reply deleted.')]);

        return back();
    }
}
