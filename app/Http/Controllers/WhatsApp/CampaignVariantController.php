<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppCampaignVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CampaignVariantController extends Controller
{
    /**
     * Add a variant to a campaign.
     */
    public function store(Request $request, WhatsAppCampaign $campaign): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($campaign->profile_id === $profile->id, 404);

        $data = $request->validate([
            'label' => [
                'required', 'string', 'max:40',
                Rule::unique('whatsapp_campaign_variants', 'label')
                    ->where('whatsapp_campaign_id', $campaign->id),
            ],
            'body' => ['required', 'string', 'max:2000'],
            'weight' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $campaign->variants()->create([
            'label' => $data['label'],
            'body' => $data['body'],
            'weight' => $data['weight'] ?? 50,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Variant saved.')]);

        return back();
    }

    /**
     * Delete a variant.
     */
    public function destroy(Request $request, WhatsAppCampaign $campaign, WhatsAppCampaignVariant $variant): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($campaign->profile_id === $profile->id, 404);
        abort_unless($variant->whatsapp_campaign_id === $campaign->id, 404);

        $variant->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Variant deleted.')]);

        return back();
    }
}
