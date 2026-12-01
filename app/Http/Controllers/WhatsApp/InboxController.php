<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\AutomationPause;
use App\Models\WhatsAppContact;
use App\Services\WhatsAppClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InboxController extends Controller
{
    /**
     * Send a free-form reply to a contact.
     */
    public function send(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:40'],
            'body' => ['required_without:media_url', 'nullable', 'string', 'max:4000'],
            'media_url' => ['nullable', 'url', 'max:2048', 'required_without:body'],
            'media_type' => ['nullable', 'in:image,document,video'],
            'template_name' => ['nullable', 'string', 'max:80'],
            'language' => ['nullable', 'string', 'max:10'],
        ]);

        $client = app(WhatsAppClient::class);
        $name = $request->string('name')->toString() ?: null;

        if (filled($data['media_url'] ?? null)) {
            $message = $client->sendMedia(
                $profile,
                $data['phone'],
                (string) $data['media_url'],
                (string) ($data['media_type'] ?? 'image'),
                $data['body'] ?? null,
                $name,
            );
        } elseif (filled($data['template_name'] ?? null)) {
            $message = $client->sendTemplate(
                $profile,
                $data['phone'],
                (string) $data['template_name'],
                (string) ($data['language'] ?? 'en_US'),
                [$name ?? (string) __('there')],
                $name,
            );
        } else {
            $message = $client->sendText(
                $profile,
                $data['phone'],
                (string) $data['body'],
                $name,
            );
        }

        if ($message?->wasSent()) {
            $phone = WhatsAppContact::normalisePhone($data['phone']);

            $contact = $profile->whatsappContacts()->firstOrCreate(
                ['phone' => $phone],
                ['source' => 'inbox', 'opted_in' => true],
            );

            $contact->update(['last_messaged_at' => now()]);

            AutomationPause::pause($profile, 'whatsapp', $phone);

            Inertia::flash('toast', ['type' => 'success', 'message' => __('Reply sent. Automations are paused for this conversation for 24 hours.')]);
        } else {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => (string) (data_get($message, 'error') ?? __('Could not send the reply. Check your WhatsApp connection.')),
            ]);
        }

        return back();
    }
}
