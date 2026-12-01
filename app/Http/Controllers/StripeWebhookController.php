<?php

namespace App\Http\Controllers;

use App\Services\Payments\StripeWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StripeWebhookController extends Controller
{
    /**
     * Verify and handle a Stripe notification.
     */
    public function __invoke(Request $request, StripeWebhook $webhook): JsonResponse
    {
        $payload = $request->getContent();

        abort_unless($webhook->verify($payload, $request->header('Stripe-Signature')), 401);

        $event = json_decode($payload, true);

        abort_unless(is_array($event), 400);

        $webhook->handle($event);

        return response()->json(['received' => true]);
    }
}
