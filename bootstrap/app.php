<?php

use App\Http\Middleware\ApiKeyAuthMiddleware;
use App\Http\Middleware\ApiModuleAccessMiddleware;
use App\Http\Middleware\ApiRateLimitMiddleware;
use App\Http\Middleware\ApiRequestLoggerMiddleware;
use App\Http\Middleware\EnsureMobileAppEnabled;
use App\Http\Middleware\IntegrationClientAuth;
use App\Http\Middleware\ReservailWebhookMiddleware;
use App\Http\Middleware\ValidateDeviceBinding;
use Illuminate\Auth\AuthenticationException;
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
            'api.ratelimit' => ApiRateLimitMiddleware::class,
            'api.logger' => ApiRequestLoggerMiddleware::class,
            'api.key' => ApiKeyAuthMiddleware::class,
            'device.binding' => ValidateDeviceBinding::class,
            'reservail.webhook' => ReservailWebhookMiddleware::class,
            'api.module' => ApiModuleAccessMiddleware::class,
            'mobile.app.enabled' => EnsureMobileAppEnabled::class,
            'integration.client' => IntegrationClientAuth::class,
        ]);

        // The app has no plain `login` route (Filament owns authentication), so guests
        // hitting a route behind the `auth` middleware must be sent to the panel login.
        $middleware->redirectGuestsTo(fn () => route('filament.admin.auth.login'));

        // Apply rate limiting and logging to all API routes
        $middleware->api(append: [
            ApiRateLimitMiddleware::class,
            ApiRequestLoggerMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Configure authentication exception handling for API routes
        $exceptions->renderable(function (AuthenticationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                    'error' => 'Authentication required',
                ], 401);
            }
        });
    })->create();
