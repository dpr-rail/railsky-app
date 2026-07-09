<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ApiRateLimitMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Rate limit: 1000 requests per hour per user (falls back to IP for guests)
     */
    public function handle(Request $request, Closure $next): Response
    {
        $identifier = $request->user()?->id ?? $request->ip();
        $key = 'api_rate_limit:'.$identifier;

        $limit = 1000; // Requests per hour
        $decaySeconds = 3600; // 1 hour

        $executed = RateLimiter::attempt(
            $key,
            $limit,
            function () use ($next, $request) {
                return $next($request);
            },
            $decaySeconds
        );

        if (! $executed) {
            return response()->json([
                'message' => 'Too many requests. Please try again later.',
                'retry_after' => RateLimiter::availableIn($key),
            ], 429);
        }

        $response = $executed;

        // Add rate limit headers
        $response->headers->set('X-RateLimit-Limit', $limit);
        $response->headers->set('X-RateLimit-Remaining', RateLimiter::remaining($key, $limit));
        $response->headers->set('X-RateLimit-Reset', now()->addSeconds($decaySeconds)->timestamp);

        return $response;
    }
}
