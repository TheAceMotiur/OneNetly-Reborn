<?php

namespace App\Services\Automations;

use App\Models\AutomationActivity;
use App\Models\ContactOptOut;
use App\Models\Profile;
use App\Services\AutomationLogger;
use App\Services\FacebookClient;
use App\Services\InstagramClient;
use App\Services\TwitterClient;
use App\Services\WhatsAppClient;
use Illuminate\Support\Str;

/**
 * Handles STOP and START style replies so consent is respected everywhere.
 *
 * A STOP is recorded, the contact is told once, and every later automation is
 * blocked by AutomationGuard. START removes the block again.
 */
class OptOutHandler
{
    /**
     * Replies that mean "stop messaging me".
     *
     * @var list<string>
     */
    public const STOP_PHRASES = [
        'stop',
        'stop messages',
        'unsubscribe',
        'opt out',
        'opt-out',
        'remove me',
        "don't message",
        'do not message',
        'no more messages',
        'cancel messages',
        'إلغاء',
        'توقف',
        'detener',
        'cancelar',
        'বন্ধ',
    ];

    /**
     * Replies that turn automated messages back on.
     *
     * @var list<string>
     */
    public const START_PHRASES = [
        'start',
        'resume',
        'subscribe',
        'unstop',
        'اشترك',
        'continuar',
        'চালু',
    ];

    /**
     * Record an opt-out or opt-in. Returns true when the message was consumed.
     */
    public function handle(Profile $profile, string $platform, string $contact, string $body, ?string $name = null, ?string $replyTo = null): bool
    {
        if (trim($contact) === '' || trim($body) === '') {
            return false;
        }

        if ($this->matches(self::START_PHRASES, $body)) {
            ContactOptOut::forget($profile, $platform, $contact);

            if ($platform === 'whatsapp') {
                $profile->whatsappContacts()->where('phone', $contact)->update(['opted_in' => true]);
            }

            $this->log($profile, $platform, $contact, $name, AutomationActivity::STATUS_SKIPPED, __('The contact asked to receive automated messages again.'));

            return false;
        }

        if ($this->matches(self::STOP_PHRASES, $body)) {
            ContactOptOut::record($profile, $platform, $contact, $body);

            if ($platform === 'whatsapp') {
                $profile->whatsappContacts()->where('phone', $contact)->update(['opted_in' => false]);
            }

            $sent = $this->confirm($profile, $platform, $contact, $name, $replyTo);

            $this->log(
                $profile,
                $platform,
                $contact,
                $name,
                $sent ? AutomationActivity::STATUS_SENT : AutomationActivity::STATUS_SKIPPED,
                __('The contact opted out. Automated messages are now blocked.'),
            );

            return true;
        }

        // Already opted out: stay silent instead of starting a new automation.
        return ContactOptOut::blocks($profile, $platform, $contact);
    }

    /**
     * Determine whether the message matches any of the phrases.
     *
     * @param  list<string>  $phrases
     */
    private function matches(array $phrases, string $body): bool
    {
        $haystack = Str::lower(trim($body));

        if ($haystack === '') {
            return false;
        }

        foreach ($phrases as $phrase) {
            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote(Str::lower($phrase), '/').'(?![\p{L}\p{N}])/u';

            if (preg_match($pattern, $haystack) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Send the one confirmation that the contact is unsubscribed.
     */
    private function confirm(Profile $profile, string $platform, string $contact, ?string $name, ?string $replyTo = null): bool
    {
        $body = __('You have been removed from automated messages. Reply START to turn them back on.');

        return match ($platform) {
            'facebook' => app(FacebookClient::class)->sendText($profile, $contact, $body, $name)?->wasSent() ?? false,
            'instagram' => app(InstagramClient::class)->sendText($profile, $contact, $body, $name)?->wasSent() ?? false,
            'whatsapp' => app(WhatsAppClient::class)->sendText($profile, $contact, $body, $name)?->wasSent() ?? false,
            'twitter' => $this->confirmOnTwitter($profile, $body, $replyTo),
            default => false,
        };
    }

    /**
     * Twitter has no DM endpoint here, so confirm in a reply when possible.
     */
    private function confirmOnTwitter(Profile $profile, string $body, ?string $replyTo = null): bool
    {
        $result = app(TwitterClient::class)->createTweet($profile, Str::limit($body, 280), $replyTo);

        return (bool) ($result['ok'] ?? false);
    }

    /**
     * Record the consent change in the activity feed.
     */
    private function log(Profile $profile, string $platform, string $contact, ?string $name, string $status, string $detail): void
    {
        app(AutomationLogger::class)->record($profile, $platform, 'opt_out', $status, [
            'trigger' => 'inbound_message',
            'contact' => $contact,
            'contact_name' => $name,
            'detail' => $detail,
        ]);
    }
}
