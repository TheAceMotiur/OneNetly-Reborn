<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppAiAgent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AiAgentController extends Controller
{
    /**
     * Update the AI agent that answers inbound WhatsApp messages.
     */
    public function update(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'tone' => ['required', Rule::in(WhatsAppAiAgent::TONES)],
            'persona' => ['nullable', 'string', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:4000'],
            'knowledge_enabled' => ['sometimes', 'boolean'],
            'auto_reply' => ['sometimes', 'boolean'],
            'handoff_keywords' => ['nullable', 'string', 'max:200'],
            'max_replies_per_conversation' => ['sometimes', 'integer', 'min:0', 'max:100'],
        ]);

        WhatsAppAiAgent::for($profile)->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('AI agent saved.')]);

        return back();
    }
}
