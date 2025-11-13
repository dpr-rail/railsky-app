<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyAuthMiddleware
{
    /**
     * Handle an incoming request with API Key authentication
     *
     * Supports both:
     * - Header: Authorization: Bearer rsk_xxxxx
     * - Query parameter: ?api_key=rsk_xxxxx
     */
    public function handle(Request $request, Closure $next, ?string $scope = null): Response
    {
        // Extract API key from header or query parameter
        $apiKeyValue = $this->extractApiKey($request);

        if (! $apiKeyValue) {
            return response()->json([
                'message' => 'API key is required. Provide it via Authorization header or api_key query parameter.',
            ], 401);
        }

        // Validate API key
        $apiKey = ApiKey::findByPlainTextKey($apiKeyValue);

        if (! $apiKey) {
            return response()->json([
                'message' => 'Invalid API key.',
            ], 401);
        }

        if (! $apiKey->isValid()) {
            return response()->json([
                'message' => 'API key is expired or inactive.',
            ], 401);
        }

        // Check scope if specified
        if ($scope && ! $apiKey->hasScope($scope)) {
            return response()->json([
                'message' => 'API key does not have the required scope: '.$scope,
            ], 403);
        }

        // Mark API key as used
        $apiKey->markAsUsed();

        // Attach API key to request for logging
        $request->attributes->set('api_key_id', $apiKey->id);
        $request->attributes->set('api_key', $apiKey);

        // Set tenant context for API key
        if ($apiKey->tenant_id) {
            $request->attributes->set('tenant_id', $apiKey->tenant_id);
        }

        return $next($request);
    }

    /**
     * Extract API key from request
     */
    protected function extractApiKey(Request $request): ?string
    {
        // Try Authorization header first (Bearer token)
        $header = $request->header('Authorization');
        if ($header && preg_match('/Bearer\s+(.+)$/i', $header, $matches)) {
            return $matches[1];
        }

        // Fallback to query parameter
        return $request->query('api_key');
    }
}
