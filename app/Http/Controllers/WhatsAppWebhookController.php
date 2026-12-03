<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\User;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use App\Services\Ai\AutomationResponder;
use App\Services\Automations\AutomationGuard;
use App\Services\Automations\OptOutHandler;
use App\Services\WhatsAppFlowRunner;
use App\Services\WhatsAppNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WhatsAppWebhookController extends Controller
{
    /**
     * Answer Meta's webhook verification challenge.
     */
    public function verify(Request $request): Response
    {
        $token = trim((string) setting('whatsapp_verify_token'));

        abort_if($token === '', 403);

        abort_unless(
            $request->query('hub_mode') === 'subscribe'
            && hash_equals($token, (string) $request->query('hub_verify_token')),
            403,
        );

        return response((string) $request->query('hub_challenge'), 200)
            ->header('Content-Type', 'text/plain');
    }

    /**
     * Store inbound messages and delivery status updates.
     */
    public function handle(Request $request): JsonResponse
    {
        $secret = trim((string) setting('whatsapp_app_secret'));

        if ($secret === '' || ! $this->signatureIsValid($request, $secret)) {
            return response()->json(['message' => 'Invalid signature.'], Response::HTTP_UNAUTHORIZED);
        }

        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);

                $phoneNumberId = (string) ($value['metadata']['phone_number_id'] ?? '');
                $profile = $this->profileFor($phoneNumberId);

                foreach ((array) ($value['messages'] ?? []) as $message) {
                    if ($profile instanceof Profile && $profile->user?->hasToolAccess('whatsapp')) {
                        $this->storeInbound($profile, $value, (array) $message);
                    }
                }

                foreach ((array) ($value['statuses'] ?? []) as $status) {
                    $this->applyStatus((array) $status);
                }
            }
        }

        return response()->json(['message' => 'ok']);
    }

    /**
     * Find the workspace connected to a WhatsApp phone number ID.
     */
    private function profileFor(string $phoneNumberId): ?Profile
    {
        if ($phoneNumberId === '') {
            return null;
        }

        return User::query()
            ->where('whatsapp_phone_number_id', $phoneNumberId)
            ->first()
            ?->workspaceProfile();
    }

    /**
     * Persist an inbound message and open a contact if needed.
     *
     * @param  array<string, mixed>  $value
     * @param  array<string, mixed>  $message
     */
    private function storeInbound(Profile $profile, array $value, array $message): void
    {
        $from = WhatsAppContact::normalisePhone((string) ($message['from'] ?? ''));

        if ($from === '') {
            return;
        }

        $name = $value['contacts'][0]['profile']['name'] ?? null;
        $type = (string) ($message['type'] ?? 'text');

        $body = $message['text']['body']
            ?? $message['button']['text']
            ?? $message['interactive']['button_reply']['title']
            ?? $message['interactive']['list_reply']['title']
            ?? $message['image']['caption']
            ?? $message['video']['caption']
            ?? $message['document']['caption']
            ?? $message['document']['filename']
            ?? null;

        $contact = $profile->whatsappContacts()->firstOrCreate(
            ['phone' => $from],
            [
                'name' => is_string($name) ? $name : null,
                'source' => 'whatsapp',
                'opted_in' => true,
            ],
        );

        $attributes = ['last_messaged_at' => now()];

        if (is_string($name) && $name !== '' && blank($contact->name)) {
            $attributes['name'] = $name;
        }

        $contact->update($attributes);

        $profile->whatsappMessages()->create([
            'contact_phone' => $from,
            'channel' => 'whatsapp',
            'contact_handle' => $from,
            'contact_name' => $contact->name,
            'direction' => 'inbound',
            'message_type' => $type,
            'body' => is_string($body) ? $body : null,
            'status' => 'received',
            'external_id' => isset($message['id']) ? (string) $message['id'] : null,
            'meta' => $message,
        ]);

        WhatsAppConversation::record($profile, $from, $contact->name, true);

        if (is_string($body) && $body !== '') {
            if (app(OptOutHandler::class)->handle($profile, 'whatsapp', $from, $body, is_string($name) ? $name : null)) {
                return;
            }

            if (app(AutomationGuard::class)->blocked($profile, 'whatsapp', $from)) {
                return;
            }

            if (app(WhatsAppFlowRunner::class)->resumeWaiting($profile, $from, $body)) {
                return;
            }

            if (app(WhatsAppFlowRunner::class)->enrollMatching(
                $profile,
                $from,
                is_string($name) ? $name : null,
                $body,
            )) {
                return;
            }

            if ($contact->wasRecentlyCreated && app(WhatsAppFlowRunner::class)->enrollForNewContact(
                $profile,
                $from,
                is_string($name) ? $name : null,
                $body,
            )) {
                return;
            }

            $notifier = app(WhatsAppNotifier::class);

            if ($notifier->keywordReply($profile, $from, $body, is_string($name) ? $name : null)) {
                return;
            }

            if (app(AutomationResponder::class)->respond(
                $profile,
                $from,
                $body,
                is_string($name) ? $name : null,
            )) {
                return;
            }
        }

        if ($contact->wasRecentlyCreated && ! app(AutomationGuard::class)->blocked($profile, 'whatsapp', $from)) {
            app(WhatsAppNotifier::class)->welcome(
                $profile,
                $from,
                is_string($name) ? $name : null,
            );
        }
    }

    /**
     * Apply a delivery status update to the matching message.
     *
     * @param  array<string, mixed>  $status
     */
    private function applyStatus(array $status): void
    {
        $externalId = (string) ($status['id'] ?? '');

        if ($externalId === '') {
            return;
        }

        $message = WhatsAppMessage::query()
            ->where('external_id', $externalId)
            ->first();

        if (! $message instanceof WhatsAppMessage) {
            return;
        }

        $state = strtolower((string) ($status['status'] ?? ''));

        $rank = ['sent' => 1, 'delivered' => 2, 'read' => 3, 'failed' => 4];
        $current = $message->status;

        $values = ['status' => $current];

        if (($rank[$state] ?? 0) >= ($rank[$current] ?? 0)) {
            $values = match ($state) {
                'delivered' => ['status' => 'delivered'],
                'read' => ['status' => 'read'],
                'failed' => [
                    'status' => 'failed',
                    'error' => $this->errorText((array) ($status['errors'] ?? [])),
                ],
                'sent' => ['status' => 'sent'],
                default => ['status' => $current],
            };
        }

        $meta = (array) $message->meta;
        $history = (array) ($meta['statuses'] ?? []);
        $history[] = [
            'status' => $state,
            'timestamp' => $status['timestamp'] ?? null,
            'recipient_id' => $status['recipient_id'] ?? null,
            'errors' => (array) ($status['errors'] ?? []),
        ];
        $meta['statuses'] = $history;
        $values['meta'] = $meta;

        $message->update($values);
    }

    /**
     * Build a readable "code: title" string from Meta's error list.
     *
     * @param  array<int, array<string, mixed>>  $errors
     */
    private function errorText(array $errors): string
    {
        $first = (array) ($errors[0] ?? []);
        $title = (string) ($first['title'] ?? $first['message'] ?? 'WhatsApp reported a failed message.');

        return isset($first['code'])
            ? (string) $first['code'].': '.$title
            : $title;
    }

    /**
     * Verify Meta's HMAC signature over the raw request body.
     */
    private function signatureIsValid(Request $request, string $secret): bool
    {
        $signature = (string) $request->header('X-Hub-Signature-256');

        if (! str_starts_with($signature, 'sha256=')) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }
}
