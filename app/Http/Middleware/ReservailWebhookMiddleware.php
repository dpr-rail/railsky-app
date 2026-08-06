<?php

namespace App\Http\Middleware;

use App\Models\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validates incoming Reservail webhook requests.
 *
 * Loads this installation's Reservail webhook secret and compares it
 * timing-safely against the Bearer token provided by Reservail.
 */
class ReservailWebhookMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = Settings::current();

        $config = $settings->reservail_settings ?? [];
        $expectedSecret = $config['webhook_secret'] ?? null;

        if (! $expectedSecret) {
            return response()->json(['error' => 'Reservail integration not configured'], 503);
        }

        $providedSecret = $request->bearerToken();

        if (! $providedSecret || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $request->attributes->set('reservail_tenant', $settings);

        return $next($request);
    }
}
