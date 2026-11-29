<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Apply the language switcher's ?lang= choice, or the user's saved language.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = Locales::supported();

        $requested = $request->query('lang');

        if (is_string($requested) && array_key_exists($requested, $supported)) {
            $request->session()->put('locale', $requested);

            $user = $request->user();

            if ($user instanceof User && $user->locale !== $requested) {
                $user->forceFill(['locale' => $requested])->saveQuietly();
            }
        }

        $candidates = [
            $request->user()?->locale,
            $request->session()->get('locale'),
            Locales::default(),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && array_key_exists($candidate, $supported)) {
                app()->setLocale($candidate);

                break;
            }
        }

        return $next($request);
    }
}
