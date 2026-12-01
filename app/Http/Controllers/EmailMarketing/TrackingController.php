<?php

namespace App\Http\Controllers\EmailMarketing;

use App\Http\Controllers\Controller;
use App\Models\EmailCampaign;
use App\Models\Subscriber;
use App\Services\EmailTracking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TrackingController extends Controller
{
    /**
     * The transparent pixel returned for every open.
     */
    private const PIXEL = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    public function __construct(private readonly EmailTracking $tracking) {}

    /**
     * Record that a subscriber opened the email.
     */
    public function open(Request $request, EmailCampaign $campaign, Subscriber $subscriber): Response
    {
        $this->ensureMatch($campaign, $subscriber);

        $this->tracking->recordOpen($campaign, $subscriber, $request->string('v')->toString());

        return response(base64_decode(self::PIXEL, true) ?: '', 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    /**
     * Record a click and forward the visitor to the destination.
     */
    public function click(Request $request, EmailCampaign $campaign, Subscriber $subscriber): RedirectResponse
    {
        $this->ensureMatch($campaign, $subscriber);

        $destination = $this->tracking->decodeUrl($request->string('u')->toString());

        abort_if($destination === null, 404);

        $this->tracking->recordClick($campaign, $subscriber, $destination, $request->string('v')->toString());

        return redirect()->away($destination);
    }

    /**
     * A tracking link may only be used for the campaign it was issued for.
     */
    private function ensureMatch(EmailCampaign $campaign, Subscriber $subscriber): void
    {
        abort_unless($campaign->profile_id === $subscriber->profile_id, 404);
    }
}
