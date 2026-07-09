<?php

namespace App\Http\Middleware;

use App\Filament\Admin\Pages\ModuleSettings;
use App\Models\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Forces every authenticated admin-panel user to the module settings page
 * until the first-run setup (module selection) has been completed.
 * Registered only in AdminPanelProvider's authMiddleware, so it never
 * touches public/API/webhook routes.
 */
class EnsureSetupCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Settings::current()->setup_completed) {
            return $next($request);
        }

        if ($request->routeIs('filament.admin.pages.module-settings')
            || $request->routeIs('filament.admin.auth.logout')) {
            return $next($request);
        }

        return redirect()->to(ModuleSettings::getUrl());
    }
}
