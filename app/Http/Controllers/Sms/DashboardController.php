<?php

namespace App\Http\Controllers\Sms;

use App\Http\Controllers\Controller;
use App\Models\SmsCampaign;
use App\Models\SmsMessage;
use App\Services\Sms\SmsAudience;
use App\Services\Sms\SmsGateway;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the SMS campaigns, audience and delivery history.
     */
    public function __invoke(Request $request, SmsAudience $audience, SmsGateway $gateway): Response
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $contacts = $profile->smsContacts()->limit(200)->get();

        $campaigns = $profile->smsCampaigns()
            ->limit(25)
            ->get()
            ->map(fn (SmsCampaign $campaign): array => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'message' => $campaign->message,
                'audience' => $campaign->audience,
                'segment' => $campaign->segment,
                'status' => $campaign->status,
                'sent_count' => $campaign->sent_count,
                'failed_count' => $campaign->failed_count,
                'skipped_count' => $campaign->skipped_count,
                'scheduled_at' => $campaign->scheduled_at?->toIso8601String(),
                'sent_at' => $campaign->sent_at?->toIso8601String(),
                'created_at' => $campaign->created_at?->toIso8601String(),
                'can_send' => $campaign->isSendable(),
            ]);

        return Inertia::render('sms/Index', [
            'gateway' => $gateway->status(),
            'stats' => [
                'contacts' => $profile->smsContacts()->count(),
                'opted_in' => $profile->smsContacts()->where('opted_in', true)->count(),
                'campaigns' => $profile->smsCampaigns()->count(),
                'delivered' => SmsMessage::query()
                    ->where('profile_id', $profile->id)
                    ->whereIn('status', ['sent', 'delivered'])
                    ->count(),
            ],
            'audience' => $audience->preview($profile),
            'segments' => $audience->segments($profile),
            'audiences' => collect(SmsCampaign::AUDIENCES)
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => __($label)])
                ->values(),
            'campaigns' => $campaigns,
            'contacts' => $contacts->map(fn ($contact): array => [
                'id' => $contact->id,
                'phone' => $contact->phone,
                'name' => $contact->name,
                'tags' => $contact->tags ?? [],
                'source' => $contact->source,
                'opted_in' => $contact->opted_in,
                'last_messaged_at' => $contact->last_messaged_at?->toIso8601String(),
            ]),
            'messages' => SmsMessage::query()
                ->where('profile_id', $profile->id)
                ->latest('id')
                ->limit(20)
                ->get()
                ->map(fn (SmsMessage $message): array => [
                    'id' => $message->id,
                    'recipient' => $message->recipient,
                    'body' => $message->body,
                    'provider' => $message->provider,
                    'status' => $message->status,
                    'error' => $message->error,
                    'created_at' => $message->created_at?->toIso8601String(),
                ]),
        ]);
    }
}
