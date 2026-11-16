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
            'api.ratelimit' => \App\Http\Middleware\ApiRateLimitMiddleware::class,
            'api.logger' => \App\Http\Middleware\ApiRequestLoggerMiddleware::class,
            'api.key' => \App\Http\Middleware\ApiKeyAuthMiddleware::class,
            'device.binding' => \App\Http\Middleware\ValidateDeviceBinding::class,
            'reservail.webhook' => \App\Http\Middleware\ReservailWebhookMiddleware::class,
            'api.module' => \App\Http\Middleware\ApiModuleAccessMiddleware::class,
            'mobile.app.enabled' => \App\Http\Middleware\EnsureMobileAppEnabled::class,
            'integration.client' => \App\Http\Middleware\IntegrationClientAuth::class,
        ]);

        // The app has no plain `login` route (Filament owns authentication), so guests
        // hitting a route behind the `auth` middleware must be sent to the panel login.
        $middleware->redirectGuestsTo(fn () => route('filament.admin.auth.login'));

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
