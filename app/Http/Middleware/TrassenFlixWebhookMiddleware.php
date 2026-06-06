<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validates incoming TrassenFlix webhook requests.
 *
 * Resolves the tenant from the route parameter, loads its TrassenFlix webhook
 * secret, and compares it timing-safely against the Bearer token provided by
 * TrassenFlix. Attaches the resolved Tenant to the request for downstream use.
 */
class TrassenFlixWebhookMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = $request->route('tenant');
        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            return response()->json(['error' => 'Tenant not found'], 404);
        }

        $settings = $tenant->trassenflix_settings ?? [];
        $expectedSecret = $settings['webhook_secret'] ?? null;

        if (! $expectedSecret) {
            return response()->json(['error' => 'TrassenFlix integration not configured'], 503);
        }

        $providedSecret = $request->bearerToken();

        if (! $providedSecret || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $request->attributes->set('trassenflix_tenant', $tenant);

        return $next($request);
    }
}
