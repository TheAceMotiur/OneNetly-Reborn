<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\WhatsAppCampaign;
use App\Services\WhatsAppCampaignSender;
use App\Services\WhatsAppClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsAppApiController extends Controller
{
    /**
     * List the workspace contacts.
     */
    public function contacts(Request $request): JsonResponse
    {
        $profile = $this->profile($request);

        $contacts = $profile->whatsappContacts()
            ->when($request->query('search'), function ($query, string $search): void {
                $query->where(fn ($query) => $query
                    ->where('phone', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%"));
            })
            ->limit(200)
            ->get(['id', 'phone', 'name', 'email', 'source', 'opted_in', 'last_messaged_at']);

        return response()->json(['data' => $contacts]);
    }

    /**
     * Send a text message to one contact.
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:40'],
            'body' => ['required', 'string', 'max:4000'],
            'name' => ['nullable', 'string', 'max:80'],
        ]);

        $profile = $this->profile($request);

        $message = app(WhatsAppClient::class)->sendText(
            $profile,
            $data['phone'],
            $data['body'],
            $data['name'] ?? null,
        );

        if ($message === null || ! $message->wasSent()) {
            return response()->json([
                'message' => (string) ($message?->error ?? 'The message could not be sent.'),
            ], 422);
        }

        return response()->json([
            'data' => [
                'id' => $message->id,
                'status' => $message->status,
                'external_id' => $message->external_id,
            ],
        ], 201);
    }

    /**
     * List campaigns for the workspace.
     */
    public function campaigns(Request $request): JsonResponse
    {
        $profile = $this->profile($request);

        $campaigns = $profile->whatsappCampaigns()
            ->limit(50)
            ->get(['id', 'name', 'status', 'sent_count', 'failed_count', 'scheduled_at', 'sent_at']);

        return response()->json(['data' => $campaigns]);
    }

    /**
     * Create a draft campaign and optionally send it straight away.
     */
    public function createCampaign(Request $request, WhatsAppCampaignSender $sender): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'message' => ['required', 'string', 'max:2000'],
            'send_now' => ['sometimes', 'boolean'],
        ]);

        $profile = $this->profile($request);

        $campaign = $profile->whatsappCampaigns()->create([
            'name' => $data['name'],
            'message' => $data['message'],
            'audience' => 'all',
            'status' => WhatsAppCampaign::STATUS_DRAFT,
        ]);

        if ((bool) ($data['send_now'] ?? false)) {
            $campaign = $sender->send($campaign);
        }

        return response()->json([
            'data' => [
                'id' => $campaign->id,
                'status' => $campaign->status,
                'sent_count' => $campaign->sent_count,
                'failed_count' => $campaign->failed_count,
            ],
        ], 201);
    }

    /**
     * List pipeline deals.
     */
    public function deals(Request $request): JsonResponse
    {
        $profile = $this->profile($request);

        $deals = $profile->whatsappDeals()
            ->limit(200)
            ->get(['id', 'title', 'contact_name', 'contact_phone', 'value', 'currency', 'stage', 'owner_id', 'closed_at']);

        return response()->json(['data' => $deals]);
    }

    /**
     * The workspace resolved from the API key.
     */
    private function profile(Request $request): Profile
    {
        $profile = $request->attributes->get('whatsapp_api_profile');

        abort_unless($profile instanceof Profile, 401);

        return $profile;
    }
}
