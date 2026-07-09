<?php

namespace App\Http\Middleware;

use App\Services\ModuleAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates an API route behind an installed_modules module/feature, mirroring
 * HasModuleAccess for Filament Resources/Pages. Replaces the deleted
 * multi-tenant ApiSubscriptionAccessMiddleware (which checked a per-table
 * Permission Matrix + subscription status — both gone now).
 *
 * Usage: ->middleware(ApiModuleAccessMiddleware::class.':personal_management')
 *        ->middleware(ApiModuleAccessMiddleware::class.':infrastructure_module,inf_train_control')
 */
class ApiModuleAccessMiddleware
{
    public function handle(Request $request, Closure $next, ?string $module = null, ?string $feature = null): Response
    {
        if (! app(ModuleAccessService::class)->canAccess($module, $feature)) {
            return response()->json([
                'error' => "Access denied: the '{$module}' module is not enabled on this installation.",
                'code' => 'MODULE_DISABLED',
            ], 403);
        }

        return $next($request);
    }
}
