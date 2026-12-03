<?php

namespace App\Http\Controllers\Sms;

use App\Http\Controllers\Controller;
use App\Models\SmsContact;
use App\Services\Sms\SmsAudience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ContactController extends Controller
{
    /**
     * Import contacts from a CSV file.
     */
    public function import(Request $request, SmsAudience $audience): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
        ]);

        $stats = $audience->importCsv($profile, $request->file('file'));

        Inertia::flash('toast', [
            'type' => $stats['created'] + $stats['updated'] > 0 ? 'success' : 'error',
            'message' => __('Imported :created new and updated :updated contacts (:skipped duplicate, :invalid unusable).', [
                'created' => $stats['created'],
                'updated' => $stats['updated'],
                'skipped' => $stats['skipped'],
                'invalid' => $stats['invalid'],
            ]),
        ]);

        return back();
    }

    /**
     * Pull phone numbers from past orders and bookings as opted-out contacts.
     */
    public function sync(Request $request, SmsAudience $audience): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $stats = $audience->syncFromOrdersAndBookings($profile);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Added :created contacts from orders and bookings. They start opted out until you enable consent.', [
                'created' => $stats['created'],
            ]),
        ]);

        return back();
    }

    /**
     * Change consent or tags for one contact.
     */
    public function update(Request $request, SmsContact $contact): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($contact->profile_id === $profile->id, 404);

        $data = $request->validate([
            'opted_in' => ['required', 'boolean'],
            'tags' => ['nullable', 'string', 'max:400'],
        ]);

        $contact->update([
            'opted_in' => (bool) $data['opted_in'],
            'tags' => SmsContact::normaliseTags($data['tags'] ?? null),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $contact->opted_in
                ? __(':phone can now receive campaign texts.', ['phone' => $contact->phone])
                : __(':phone will be skipped in campaigns.', ['phone' => $contact->phone]),
        ]);

        return back();
    }

    /**
     * Remove one contact from the audience.
     */
    public function destroy(Request $request, SmsContact $contact): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($contact->profile_id === $profile->id, 404);

        $contact->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Contact removed.')]);

        return back();
    }
}
