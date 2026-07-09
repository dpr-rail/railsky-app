<?php

namespace App\Http\Middleware;

use App\Models\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validates incoming TrassenFlix webhook requests.
 *
 * Loads this installation's TrassenFlix webhook secret and compares it
 * timing-safely against the Bearer token provided by TrassenFlix.
 */
class TrassenFlixWebhookMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = Settings::current();

        $config = $settings->trassenflix_settings ?? [];
        $expectedSecret = $config['webhook_secret'] ?? null;

        if (! $expectedSecret) {
            return response()->json(['error' => 'TrassenFlix integration not configured'], 503);
        }

        $providedSecret = $request->bearerToken();

        if (! $providedSecret || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $request->attributes->set('trassenflix_tenant', $settings);

        return $next($request);
    }
}
