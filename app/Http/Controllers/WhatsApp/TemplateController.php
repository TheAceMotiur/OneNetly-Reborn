<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TemplateController extends Controller
{
    /**
     * Save a new template.
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:80', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('whatsapp_templates', 'name')
                    ->where('profile_id', $profile->id)
                    ->where('language', $request->string('language', 'en_US')->toString()),
            ],
            'category' => ['required', Rule::in(['marketing', 'utility', 'authentication'])],
            'language' => ['nullable', 'string', 'max:10'],
            'header' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:1024'],
            'footer' => ['nullable', 'string', 'max:120'],
            'buttons' => ['nullable', 'array', 'max:3'],
            'buttons.*' => ['string', 'max:25'],
            'status' => ['nullable', Rule::in(['approved', 'pending', 'rejected'])],
        ]);

        $profile->whatsappTemplates()->create([
            'name' => $data['name'],
            'category' => $data['category'],
            'language' => $data['language'] ?? 'en_US',
            'header' => $data['header'] ?? null,
            'body' => $data['body'],
            'footer' => $data['footer'] ?? null,
            'buttons' => array_values(array_filter($data['buttons'] ?? [])),
            'status' => $data['status'] ?? 'approved',
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Template saved.')]);

        return back();
    }

    /**
     * Update a template.
     */
    public function update(Request $request, WhatsAppTemplate $template): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($template->profile_id === $profile->id, 404);

        $data = $request->validate([
            'body' => ['sometimes', 'required', 'string', 'max:1024'],
            'header' => ['sometimes', 'nullable', 'string', 'max:120'],
            'footer' => ['sometimes', 'nullable', 'string', 'max:120'],
            'status' => ['sometimes', Rule::in(['approved', 'pending', 'rejected'])],
        ]);

        $template->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Template updated.')]);

        return back();
    }

    /**
     * Delete a template.
     */
    public function destroy(Request $request, WhatsAppTemplate $template): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($template->profile_id === $profile->id, 404);

        $template->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Template deleted.')]);

        return back();
    }
}
