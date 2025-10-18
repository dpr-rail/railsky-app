<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'subscription.access' => \App\Http\Middleware\CheckSubscriptionAccess::class,
            'readonly.access' => \App\Http\Middleware\EnforceReadOnlyAccess::class,
        ]);

        // Apply read-only middleware to all web routes (admin panel)
        $middleware->web(append: [
            \App\Http\Middleware\EnforceReadOnlyAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
