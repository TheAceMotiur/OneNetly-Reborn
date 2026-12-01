<?php

namespace App\Http\Controllers;

use App\Services\Payments\PayPalWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PayPalWebhookController extends Controller
{
    /**
     * Verify and handle a PayPal REST webhook notification.
     */
    public function __invoke(Request $request, PayPalWebhook $webhook): JsonResponse
    {
        /** @var array<string, mixed> $event */
        $event = (array) $request->json()->all();

        if ($event === [] || ! $webhook->verify($request, $event)) {
            return response()->json(['message' => 'Invalid signature.'], Response::HTTP_BAD_REQUEST);
        }

        $webhook->handle($event);

        return response()->json(['message' => 'ok']);
    }
}
