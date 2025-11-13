<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscriptionAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ?string $requiredModule = null, ?string $requiredFeature = null): Response
    {
        // Skip for SuperAdmin panel
        if ($request->is('super-admin/*')) {
            return $next($request);
        }

        // Check if user is authenticated
        if (! Auth::check()) {
            return $next($request);
        }

        // In multi-database tenancy, get tenant from tenancy context
        if (! tenancy()->initialized) {
            return $next($request);
        }

        $tenant = tenancy()->tenant;

        // Check module access
        if ($requiredModule && ! $tenant->hasModule($requiredModule)) {
            return redirect()
                ->route('filament.admin.pages.upgrade-required', [
                    'type' => 'module',
                    'code' => $requiredModule,
                ])
                ->with('error', "This feature requires the {$requiredModule} module.");
        }

        // Check feature access
        if ($requiredFeature && ! $tenant->hasFeature($requiredFeature)) {
            return redirect()
                ->route('filament.admin.pages.upgrade-required', [
                    'type' => 'feature',
                    'code' => $requiredFeature,
                ])
                ->with('error', "This feature requires a subscription to {$requiredFeature}.");
        }

        return $next($request);
    }
}
