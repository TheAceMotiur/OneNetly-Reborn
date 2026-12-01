<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppTrackedLink;
use Illuminate\Http\RedirectResponse;

class TrackedLinkController extends Controller
{
    /**
     * Count the click and send the visitor to the original URL.
     */
    public function __invoke(WhatsAppTrackedLink $link): RedirectResponse
    {
        return redirect()->away($link->tap(), 302);
    }
}
