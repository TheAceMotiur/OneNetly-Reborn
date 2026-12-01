<?php

namespace App\Http\Controllers\Bio;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\Subscriber;
use App\Services\EmailMarketingNotifier;
use App\Services\EmailSequenceEnroller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PublicSubscriberController extends Controller
{
    /**
     * Add an email address to the page's audience.
     */
    public function store(Request $request, string $username): RedirectResponse
    {
        $profile = Profile::query()
            ->where('username', $username)
            ->where('is_published', true)
            ->firstOrFail();

        $data = $request->validate([
            'email' => ['required', 'email', 'max:120'],
        ]);

        $doubleOptIn = $profile->user->email_marketing_enabled
            && $profile->user->email_double_opt_in;

        $subscriber = $profile->subscribers()->firstOrCreate([
            'email' => mb_strtolower($data['email']),
        ], [
            'source' => 'public_page',
            'status' => $doubleOptIn ? Subscriber::STATUS_PENDING : Subscriber::STATUS_CONFIRMED,
            'confirmation_token' => $doubleOptIn ? Str::random(48) : null,
            'confirmed_at' => $doubleOptIn ? null : now(),
        ]);

        if ($doubleOptIn) {
            if ($subscriber->wasRecentlyCreated || $subscriber->status === Subscriber::STATUS_PENDING) {
                app(EmailMarketingNotifier::class)->confirmation($subscriber);
            }
        } elseif ($subscriber->status === Subscriber::STATUS_PENDING) {
            $subscriber->update([
                'status' => Subscriber::STATUS_CONFIRMED,
                'confirmed_at' => now(),
                'confirmation_token' => null,
            ]);

            app(EmailMarketingNotifier::class)->welcome($subscriber);
            app(EmailSequenceEnroller::class)->enroll($subscriber);
        } elseif ($subscriber->wasRecentlyCreated) {
            app(EmailMarketingNotifier::class)->welcome($subscriber);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $doubleOptIn
                ? __('Almost there. Check your inbox and confirm your email address.')
                : __('You are on the list. Thanks for subscribing!'),
        ]);

        return back();
    }

    /**
     * Confirm a double opt-in signup.
     */
    public function confirm(string $token): RedirectResponse
    {
        $subscriber = Subscriber::query()
            ->where('confirmation_token', $token)
            ->firstOrFail();

        if ($subscriber->status === Subscriber::STATUS_PENDING) {
            $subscriber->update([
                'status' => Subscriber::STATUS_CONFIRMED,
                'confirmed_at' => now(),
                'confirmation_token' => null,
            ]);

            app(EmailMarketingNotifier::class)->welcome($subscriber);
            app(EmailSequenceEnroller::class)->enroll($subscriber);
        }

        $subscriber->loadMissing('profile');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Your email is confirmed. You are on the list!'),
        ]);

        return redirect()->to(route('bio.show', $subscriber->profile->username));
    }
}
