<?php

namespace App\Http\Middleware;

use App\Models\WhatsAppApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateWhatsAppApiKey
{
    /**
     * Resolve the workspace from the bearer token and continue the request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->bearerToken();

        $key = WhatsAppApiKey::findByToken($token);

        if ($key === null) {
            return response()->json(['message' => 'Invalid API key.'], 401);
        }

        $profile = $key->profile;

        if (! $profile->user?->hasToolAccess('whatsapp')) {
            return response()->json(['message' => 'This workspace does not have WhatsApp access.'], 403);
        }

        $key->update(['last_used_at' => now()]);

        $request->attributes->set('whatsapp_api_profile', $profile);
        $request->attributes->set('whatsapp_api_key', $key);

        return $next($request);
    }
}
