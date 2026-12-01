<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\User;

class PersonalDataExporter
{
    /**
     * Everything the account owns, ready to be downloaded as JSON.
     *
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        return [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'locale' => $user->locale,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'terms_accepted_at' => $user->terms_accepted_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'profiles' => $user->profiles()
                ->get()
                ->map(fn (Profile $profile): array => $this->profile($profile))
                ->values()
                ->all(),
            'purchases' => $user->purchases()
                ->with('plan:id,name,plan_type')
                ->get()
                ->toArray(),
            'knowledge' => $user->knowledge()->get()->toArray(),
        ];
    }

    /**
     * One page or restaurant with everything attached to it.
     *
     * @return array<string, mixed>
     */
    private function profile(Profile $profile): array
    {
        return [
            'profile' => $profile->only([
                'username',
                'display_name',
                'bio',
                'business_type',
                'is_published',
                'created_at',
            ]),
            'links' => $profile->links()->get()->toArray(),
            'social_links' => $profile->socials()->get()->toArray(),
            'orders' => $profile->orders()->get()->toArray(),
            'reservations' => $profile->reservations()->get()->toArray(),
            'subscribers' => $profile->subscribers()->get()->toArray(),
            'loyalty_accounts' => $profile->loyaltyAccounts()->get()->toArray(),
            'whatsapp_contacts' => $profile->whatsappContacts()->get()->toArray(),
            'email_campaigns' => $profile->emailCampaigns()
                ->get(['id', 'subject', 'status', 'sent_count', 'failed_count', 'created_at'])
                ->toArray(),
        ];
    }
}
