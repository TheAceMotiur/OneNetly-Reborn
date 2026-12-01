<?php

namespace App\Http\Controllers;

use App\Services\Payments\PaddleWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaddleWebhookController extends Controller
{
    /**
     * Verify and handle a Paddle notification.
     */
    public function __invoke(Request $request, PaddleWebhook $webhook): JsonResponse
    {
        $payload = $request->getContent();

        abort_unless($webhook->verify($payload, $request->header('Paddle-Signature')), 401);

        $event = json_decode($payload, true);

        abort_unless(is_array($event), 400);

        $webhook->handle($event);

        return response()->json(['received' => true]);
    }
}
