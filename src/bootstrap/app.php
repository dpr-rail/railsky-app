<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'subscription.access' => \App\Http\Middleware\CheckSubscriptionAccess::class,
            'readonly.access' => \App\Http\Middleware\EnforceReadOnlyAccess::class,
            'api.ratelimit' => \App\Http\Middleware\ApiRateLimitMiddleware::class,
            'api.logger' => \App\Http\Middleware\ApiRequestLoggerMiddleware::class,
            'api.key' => \App\Http\Middleware\ApiKeyAuthMiddleware::class,
            'api.subscription' => \App\Http\Middleware\ApiSubscriptionAccessMiddleware::class,
            'device.binding' => \App\Http\Middleware\ValidateDeviceBinding::class,
            'trassenflix.webhook' => \App\Http\Middleware\TrassenFlixWebhookMiddleware::class,
        ]);

        // Apply tenancy initialization FIRST (before any other middleware)
        $middleware->web(prepend: [
            \App\Http\Middleware\EnsureTenancyInitialized::class,
        ]);

        // Apply tenancy initialization for API routes as well (via X-Tenant header)
        $middleware->api(prepend: [
            \App\Http\Middleware\EnsureTenancyInitialized::class,
        ]);

        // Apply read-only middleware to all web routes (admin panel)
        $middleware->web(append: [
            \App\Http\Middleware\EnforceReadOnlyAccess::class,
        ]);

        // Apply rate limiting and logging to all API routes
        $middleware->api(append: [
            \App\Http\Middleware\ApiRateLimitMiddleware::class,
            \App\Http\Middleware\ApiRequestLoggerMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Configure authentication exception handling for API routes
        $exceptions->renderable(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                    'error' => 'Authentication required',
                ], 401);
            }
        });
    })->create();
