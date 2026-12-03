<?php

namespace App\Http\Controllers\WhatsApp;

use App\Enums\InboxChannel;
use App\Http\Controllers\Controller;
use App\Models\AutomationPause;
use App\Models\Profile;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppTemplate;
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
            'body' => ['required_without_all:media_url,template_name', 'nullable', 'string', 'max:4000'],
            'media_url' => ['nullable', 'url', 'max:2048', 'required_without_all:body,template_name'],
            'media_type' => ['nullable', 'in:image,document,video,audio'],
            'template_name' => ['nullable', 'string', 'max:80'],
            'language' => ['nullable', 'string', 'max:10'],
            'template_params' => ['nullable', 'array', 'max:10'],
            'template_params.*' => ['nullable', 'string', 'max:1024'],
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

        if (blank($data['template_name'] ?? null) && ! $this->withinSessionWindow($profile, $handle)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __("WhatsApp's 24-hour window is closed for this contact. Send an approved template instead, or wait for the customer to message you."),
            ]);

            return back();
        }

        return $this->sendOnWhatsApp($profile, $handle, $data, $name);
    }

    /**
     * Determine whether the customer messaged this business in the last 24 hours.
     */
    private function withinSessionWindow(Profile $profile, string $phone): bool
    {
        $normalised = WhatsAppContact::normalisePhone($phone);

        if ($normalised === '') {
            return false;
        }

        return $profile->whatsappMessages()
            ->where('channel', 'whatsapp')
            ->where('direction', 'inbound')
            ->where('contact_phone', $normalised)
            ->where('created_at', '>=', now()->subDay())
            ->exists();
    }

    /**
     * Resolve the body variables for an approved template.
     *
     * @param  array<int, string|null>  $params
     * @return array<int, string>
     */
    private function templateParameters(
        Profile $profile,
        string $template,
        string $language,
        array $params,
        ?string $contactName,
    ): array {
        $values = collect($params)
            ->map(fn (mixed $value): string => trim((string) $value))
            ->filter(fn (string $value): bool => $value !== '')
            ->values()
            ->all();

        if ($values !== []) {
            return $values;
        }

        $row = $profile->whatsappTemplates()
            ->where('name', $template)
            ->where('language', $language)
            ->first();

        $count = $row instanceof WhatsAppTemplate
            ? (int) preg_match_all('/\{\{\s*\d+\s*\}\}/', (string) $row->body)
            : 0;

        return $count > 0
            ? array_fill(0, $count, $contactName ?: (string) __('there'))
            : [];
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
            $language = (string) ($data['language'] ?? 'en_US');

            $message = $client->sendTemplate(
                $profile,
                $phone,
                (string) $data['template_name'],
                $language,
                $this->templateParameters(
                    $profile,
                    (string) $data['template_name'],
                    $language,
                    (array) ($data['template_params'] ?? []),
                    $name,
                ),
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
