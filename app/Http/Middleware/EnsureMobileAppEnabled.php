<?php

namespace App\Http\Middleware;

use App\Services\ModuleAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Master switch for the Railsky Mobile (Flutter) app, independent of which
 * individual modules are enabled — lets the admin disable mobile app usage
 * entirely (login, onboarding, sync) via the 'mobile_app_access' feature
 * toggle on the Module Settings page.
 */
class EnsureMobileAppEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app(ModuleAccessService::class)->isFeatureEnabled('mobile_app_access')) {
            return response()->json([
                'error' => 'Mobile app access is currently disabled on this installation.',
                'code' => 'MOBILE_APP_DISABLED',
            ], 403);
        }

        return $next($request);
    }
}
