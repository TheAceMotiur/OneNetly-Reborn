<?php

namespace App\Http\Controllers\WhatsApp;

use App\Enums\InboxChannel;
use App\Http\Controllers\Controller;
use App\Models\AutomationPause;
use App\Models\Profile;
use App\Models\WhatsAppContact;
use App\Services\FacebookClient;
use App\Services\Inbox\UnifiedInbox;
use App\Services\InstagramClient;
use App\Services\WhatsAppClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class InboxController extends Controller
{
    /**
     * Send a free-form reply on the conversation's channel.
     */
    public function send(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'channel' => ['nullable', Rule::in(InboxChannel::values())],
            'phone' => ['required', 'string', 'max:40'],
            'name' => ['nullable', 'string', 'max:80'],
            'body' => ['required_without:media_url', 'nullable', 'string', 'max:4000'],
            'media_url' => ['nullable', 'url', 'max:2048', 'required_without:body'],
            'media_type' => ['nullable', 'in:image,document,video'],
            'template_name' => ['nullable', 'string', 'max:80'],
            'language' => ['nullable', 'string', 'max:10'],
        ]);

        $channel = InboxChannel::from($data['channel'] ?? InboxChannel::Whatsapp->value);
        $handle = trim($data['phone']);
        $name = $request->string('name')->toString() ?: null;

        if (! $channel->availableFor($profile->user)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __(':channel is not connected. Add its credentials first.', [
                    'channel' => $channel->label(),
                ]),
            ]);

            return back();
        }

        if ($channel !== InboxChannel::Whatsapp) {
            return $this->sendOnMetaChannel($profile, $channel, $handle, $data, $name);
        }

        return $this->sendOnWhatsApp($profile, $handle, $data, $name);
    }

    /**
     * Send a WhatsApp reply with optional media or a template.
     *
     * @param  array<string, mixed>  $data
     */
    private function sendOnWhatsApp(Profile $profile, string $phone, array $data, ?string $name): RedirectResponse
    {
        $client = app(WhatsAppClient::class);

        if (filled($data['media_url'] ?? null)) {
            $message = $client->sendMedia(
                $profile,
                $phone,
                (string) $data['media_url'],
                (string) ($data['media_type'] ?? 'image'),
                $data['body'] ?? null,
                $name,
            );
        } elseif (filled($data['template_name'] ?? null)) {
            $message = $client->sendTemplate(
                $profile,
                $phone,
                (string) $data['template_name'],
                (string) ($data['language'] ?? 'en_US'),
                [$name ?? (string) __('there')],
                $name,
            );
        } else {
            $message = $client->sendText(
                $profile,
                $phone,
                (string) $data['body'],
                $name,
            );
        }

        if ($message?->wasSent()) {
            $normalised = WhatsAppContact::normalisePhone($phone);

            $contact = $profile->whatsappContacts()->firstOrCreate(
                ['phone' => $normalised],
                ['source' => 'inbox', 'opted_in' => true],
            );

            $contact->update(['last_messaged_at' => now()]);

            AutomationPause::pause($profile, 'whatsapp', $normalised);

            Inertia::flash('toast', ['type' => 'success', 'message' => __('Reply sent. Automations are paused for this conversation for 24 hours.')]);
        } else {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => (string) (data_get($message, 'error') ?? __('Could not send the reply. Check your WhatsApp connection.')),
            ]);
        }

        return back();
    }

    /**
     * Send an Instagram direct message or a Messenger reply.
     *
     * @param  array<string, mixed>  $data
     */
    private function sendOnMetaChannel(
        Profile $profile,
        InboxChannel $channel,
        string $handle,
        array $data,
        ?string $name,
    ): RedirectResponse {
        $body = trim((string) ($data['body'] ?? ''));

        if ($body === '') {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Write a text reply for :channel.', ['channel' => $channel->label()]),
            ]);

            return back();
        }

        app(UnifiedInbox::class)->conversation($profile, $channel, $handle, $name);

        $message = $channel === InboxChannel::Instagram
            ? app(InstagramClient::class)->sendText($profile, $handle, $body, $name)
            : app(FacebookClient::class)->sendText($profile, $handle, $body, $name);

        if ($message?->wasSent()) {
            AutomationPause::pause($profile, $channel->value, $handle);

            Inertia::flash('toast', ['type' => 'success', 'message' => __('Reply sent. Automations are paused for this conversation for 24 hours.')]);
        } else {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => (string) (data_get($message, 'error') ?? __('Could not send the reply. Check your :channel connection.', [
                    'channel' => $channel->label(),
                ])),
            ]);
        }

        return back();
    }
}
