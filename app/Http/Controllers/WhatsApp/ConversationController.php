<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\WhatsAppConversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Inertia\Inertia;

class ConversationController extends Controller
{
    /**
     * Update the inbox state of one conversation.
     */
    public function update(Request $request, WhatsAppConversation $conversation): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($conversation->profile_id === $profile->id, 404);

        $data = $request->validate([
            'status' => ['sometimes', Rule::in(WhatsAppConversation::STATUSES)],
            'priority' => ['sometimes', Rule::in(WhatsAppConversation::PRIORITIES)],
            'assigned_to' => ['sometimes', 'nullable', 'integer', $this->memberRule($profile)],
            'is_archived' => ['sometimes', 'boolean'],
            'is_pinned' => ['sometimes', 'boolean'],
            'snoozed_until' => ['sometimes', 'nullable', 'date'],
            'unread_count' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => ['integer', Rule::exists('whatsapp_tags', 'id')->where('profile_id', $profile->id)],
        ]);

        if (array_key_exists('is_archived', $data) && $data['is_archived']) {
            $data['status'] = WhatsAppConversation::STATUS_RESOLVED;
        }

        if (array_key_exists('unread_count', $data)) {
            $data['unread_count'] = (int) $data['unread_count'];
        }

        $tagIds = $data['tag_ids'] ?? null;

        unset($data['tag_ids']);

        $conversation->update($data);

        if (is_array($tagIds)) {
            $conversation->tags()->sync($tagIds);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Conversation updated.')]);

        return back();
    }

    /**
     * Clear the unread badge for a conversation.
     */
    public function read(Request $request, WhatsAppConversation $conversation): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($conversation->profile_id === $profile->id, 404);

        $conversation->update(['unread_count' => 0]);

        return back();
    }

    /**
     * Add a private note to a conversation.
     */
    public function storeNote(Request $request, WhatsAppConversation $conversation): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($conversation->profile_id === $profile->id, 404);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $conversation->notes()->create([
            'user_id' => $request->user()?->id,
            'body' => $data['body'],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note added.')]);

        return back();
    }

    /**
     * Only teammates of this page can be assigned a conversation.
     */
    private function memberRule(Profile $profile): Exists
    {
        return Rule::exists('users', 'id')->whereIn(
            'id',
            $profile->members()->pluck('users.id')->push($profile->user_id)->all(),
        );
    }
}
