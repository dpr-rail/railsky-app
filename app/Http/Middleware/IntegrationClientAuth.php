<?php

namespace App\Http\Middleware;

use App\Models\InfIntegrationClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates external systems (e.g. track sensors) by bearer token (inf_integration_clients).
 * Usage: ->middleware('integration.client:occupancy:write')
 */
class IntegrationClientAuth
{
    public function handle(Request $request, Closure $next, ?string $ability = null): Response
    {
        $token = $request->bearerToken();
        $client = $token ? InfIntegrationClient::findByToken($token) : null;

        if (! $client) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        if ($ability && ! $client->can($ability)) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        // Cheap, non-blocking usage marker (at most once a minute).
        if (! $client->last_used_at || $client->last_used_at->lt(now()->subMinute())) {
            $client->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        $request->attributes->set('integration_client', $client);

        return $next($request);
    }
}
