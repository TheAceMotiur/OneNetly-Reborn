<?php

namespace App\Http\Controllers;

use App\Services\PayPalIpn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PayPalIpnController extends Controller
{
    /**
     * Handle PayPal's payment notification and activate the plan.
     */
    public function __invoke(Request $request, PayPalIpn $ipn): JsonResponse
    {
        $body = (string) $request->getContent();

        if (! $ipn->verified($body)) {
            return response()->json(['message' => 'Invalid notification.'], Response::HTTP_BAD_REQUEST);
        }

        /** @var array<string, mixed> $payload */
        $payload = [];

        parse_str($body, $payload);

        $ipn->apply($payload);

        return response()->json(['message' => 'ok']);
    }
}
