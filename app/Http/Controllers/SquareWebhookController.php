<?php

namespace App\Http\Controllers;

use App\Services\Payments\SquareWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SquareWebhookController extends Controller
{
    /**
     * Verify and handle a Square notification.
     */
    public function __invoke(Request $request, SquareWebhook $webhook): JsonResponse
    {
        $payload = $request->getContent();

        abort_unless($webhook->verify($payload, $request->header('x-square-hmacsha256-signature')), 401);

        $event = json_decode($payload, true);

        abort_unless(is_array($event), 400);

        $webhook->handle($event);

        return response()->json(['received' => true]);
    }
}
