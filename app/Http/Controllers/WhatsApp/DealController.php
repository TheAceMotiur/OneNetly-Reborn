<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\WhatsAppDeal;
use App\Models\WhatsAppDealTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Inertia\Inertia;

class DealController extends Controller
{
    /**
     * Create a deal, optionally from a conversation.
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_name' => ['nullable', 'string', 'max:80'],
            'value' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'currency' => ['nullable', 'string', 'size:3'],
            'stage' => ['nullable', Rule::in(WhatsAppDeal::STAGES)],
            'owner_id' => ['nullable', 'integer', $this->memberRule($profile)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $profile->whatsappDeals()->create([
            ...$data,
            'value' => $data['value'] ?? 0,
            'currency' => $data['currency'] ?? 'USD',
            'stage' => $data['stage'] ?? 'new',
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Deal created.')]);

        return back();
    }

    /**
     * Update a deal, including moving it between stages.
     */
    public function update(Request $request, WhatsAppDeal $deal): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($deal->profile_id === $profile->id, 404);

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:120'],
            'value' => ['sometimes', 'numeric', 'min:0', 'max:99999999'],
            'stage' => ['sometimes', Rule::in(WhatsAppDeal::STAGES)],
            'owner_id' => ['sometimes', 'nullable', 'integer', $this->memberRule($profile)],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        if (isset($data['stage'])) {
            $data['closed_at'] = in_array($data['stage'], ['won', 'lost'], true) ? now() : null;
        }

        $deal->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Deal updated.')]);

        return back();
    }

    /**
     * Delete a deal.
     */
    public function destroy(Request $request, WhatsAppDeal $deal): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($deal->profile_id === $profile->id, 404);

        $deal->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Deal deleted.')]);

        return back();
    }

    /**
     * Add a follow-up task to a deal.
     */
    public function storeTask(Request $request, WhatsAppDeal $deal): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($deal->profile_id === $profile->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'due_at' => ['nullable', 'date'],
        ]);

        $deal->tasks()->create([
            'user_id' => $request->user()?->id,
            'title' => $data['title'],
            'due_at' => $data['due_at'] ?? null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task added.')]);

        return back();
    }

    /**
     * Mark a follow-up task complete or open again.
     */
    public function toggleTask(Request $request, WhatsAppDeal $deal, WhatsAppDealTask $task): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($deal->profile_id === $profile->id, 404);
        abort_unless($task->whatsapp_deal_id === $deal->id, 404);

        $task->update([
            'completed_at' => $task->completed_at === null ? now() : null,
        ]);

        return back();
    }

    /**
     * Only teammates of this page can own a deal.
     */
    private function memberRule(Profile $profile): Exists
    {
        return Rule::exists('users', 'id')->whereIn(
            'id',
            $profile->members()->pluck('users.id')->push($profile->user_id)->all(),
        );
    }
}
