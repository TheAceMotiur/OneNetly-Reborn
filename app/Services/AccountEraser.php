<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountEraser
{
    /**
     * Close the account: remove the personal content, anonymise the guest
     * details on past orders and bookings, and retire the login.
     *
     * When there is financial history the records stay, because businesses
     * and tax authorities require the order and booking history to survive,
     * so the account is soft deleted. Otherwise everything is removed.
     *
     * @return array{orders: int, reservations: int, profiles: int}
     */
    public function erase(User $user): array
    {
        return DB::transaction(function () use ($user): array {
            $profiles = $user->profiles()->get();
            $orders = 0;
            $reservations = 0;

            foreach ($profiles as $profile) {
                $orders += $profile->orders()->update([
                    'customer_name' => __('Deleted customer'),
                    'customer_phone' => '',
                    'customer_email' => null,
                    'notes' => null,
                ]);

                $reservations += $profile->reservations()->update([
                    'name' => __('Deleted customer'),
                    'phone' => '',
                    'email' => null,
                    'notes' => null,
                ]);

                $profile->links()->delete();
                $profile->socials()->delete();
                $profile->subscribers()->delete();
                $profile->whatsappMessages()->delete();
                $profile->whatsappContacts()->delete();
                $profile->facebookMessages()->delete();
                $profile->instagramMessages()->delete();
                $profile->twitterPosts()->delete();
                $profile->loyaltyAccounts()->delete();
                $profile->emailCampaigns()->delete();

                $profile->update([
                    'username' => 'deleted-'.$profile->id.'-'.Str::lower(Str::random(6)),
                    'display_name' => __('Deleted account'),
                    'bio' => null,
                    'avatar_path' => null,
                    'is_published' => false,
                ]);
            }

            $count = $profiles->count();
            $hasFinancialRecords = $orders > 0 || $reservations > 0;

            $user->update([
                'name' => __('Deleted account'),
                'email' => 'deleted-'.$user->id.'-'.Str::lower(Str::random(6)).'@deleted.invalid',
                'password' => Str::random(64),
                'email_verified_at' => null,
                'locale' => null,
                'whatsapp_enabled' => false,
                'whatsapp_access_token' => null,
                'whatsapp_phone_number_id' => null,
                'whatsapp_business_account_id' => null,
                'facebook_enabled' => false,
                'facebook_page_id' => null,
                'facebook_page_name' => null,
                'facebook_page_access_token' => null,
                'instagram_enabled' => false,
                'instagram_account_id' => null,
                'instagram_username' => null,
                'instagram_access_token' => null,
                'twitter_enabled' => false,
                'twitter_username' => null,
                'twitter_user_id' => null,
                'twitter_access_token' => null,
                'twitter_refresh_token' => null,
                'twitter_token_expires_at' => null,
            ]);

            if ($hasFinancialRecords) {
                // The order and booking history must survive, so the closed
                // account stays as an anonymous row and the login is gone.
                $user->delete();
            } else {
                $user->profiles()->delete();
                $user->forceDelete();
            }

            return [
                'orders' => $orders,
                'reservations' => $reservations,
                'profiles' => $count,
            ];
        });
    }
}
