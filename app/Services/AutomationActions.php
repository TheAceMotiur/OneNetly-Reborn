<?php

namespace App\Services;

use App\Mail\AutomationLeadNotification;
use App\Models\Profile;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppDeal;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class AutomationActions
{
    /**
     * Run the actions configured for every channel after an automation sends.
     *
     * @param  array{trigger: string, contact?: string|null, contact_name?: string|null, rule?: string|null, detail?: string|null, flow_id?: int|null, step_index?: int|null, option_label?: string|null}  $context
     */
    public function handle(Profile $profile, string $tool, string $key, array $context): void
    {
        $contact = trim((string) ($context['contact'] ?? ''));

        if ($profile->automation_lead_capture && $contact !== '') {
            $this->captureLead($profile, $tool, $key, $contact, $context);
        }

        if ($profile->automation_notify_email) {
            $this->notifyOwner($profile, $tool, $key, $contact, $context);
        }

        if (filled($profile->automation_webhook_url)) {
            $this->sendWebhook($profile, $tool, $key, $contact, $context);
        }
    }

    /**
     * Add a lead to the WhatsApp CRM so every channel feeds one pipeline.
     *
     * @param  array<string, mixed>  $context
     */
    private function captureLead(Profile $profile, string $tool, string $key, string $contact, array $context): void
    {
        $phone = Str::limit(
            WhatsAppContact::normalisePhone($contact) ?: $contact,
            40,
            '',
        );

        if ($phone === '') {
            return;
        }

        $email = filter_var($contact, FILTER_VALIDATE_EMAIL);

        try {
            WhatsAppContact::query()->firstOrCreate(
                ['profile_id' => $profile->id, 'phone' => $phone],
                [
                    'name' => Str::limit((string) ($context['contact_name'] ?? ''), 80, '') ?: null,
                    'email' => $email !== false ? $email : null,
                    'source' => Str::limit($tool, 30, ''),
                    'opted_in' => false,
                ],
            );

            WhatsAppDeal::query()->firstOrCreate(
                [
                    'profile_id' => $profile->id,
                    'contact_phone' => $phone,
                    'title' => 'New lead from '.Str::headline($tool),
                ],
                [
                    'contact_name' => Str::limit((string) ($context['contact_name'] ?? ''), 80, '') ?: null,
                    'value' => 0,
                    'currency' => $profile->menu_currency ?: 'USD',
                    'stage' => 'new',
                    'notes' => Str::limit(sprintf(
                        'Captured by the %s automation "%s". %s',
                        $tool,
                        $key,
                        (string) ($context['detail'] ?? ''),
                    ), 2000, ''),
                ],
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Email the owner about the automation run.
     *
     * @param  array<string, mixed>  $context
     */
    private function notifyOwner(Profile $profile, string $tool, string $key, string $contact, array $context): void
    {
        $owner = $profile->user;

        if ($owner === null || blank($owner->email)) {
            return;
        }

        try {
            Mail::to($owner->email)->send(new AutomationLeadNotification(
                $profile,
                $tool,
                $key,
                $contact !== '' ? $contact : null,
                isset($context['detail']) ? (string) $context['detail'] : null,
                route('dashboard'),
            ));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * POST the run to the user's automation webhook.
     *
     * @param  array<string, mixed>  $context
     */
    private function sendWebhook(Profile $profile, string $tool, string $key, string $contact, array $context): void
    {
        $url = (string) $profile->automation_webhook_url;

        if (blank($url)) {
            return;
        }

        $payload = [
            'event' => 'automation.sent',
            'profile' => $profile->username,
            'tool' => $tool,
            'automation' => $key,
            'trigger' => $context['trigger'] ?? null,
            'contact' => $contact !== '' ? $contact : null,
            'contact_name' => $context['contact_name'] ?? null,
            'rule' => $context['rule'] ?? null,
            'detail' => $context['detail'] ?? null,
            'sent_at' => now()->toIso8601String(),
        ];

        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';

        try {
            Http::timeout(3)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Automation-Signature' => hash_hmac('sha256', $body, (string) config('app.key')),
                ])
                ->withBody($body, 'application/json')
                ->post($url);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
