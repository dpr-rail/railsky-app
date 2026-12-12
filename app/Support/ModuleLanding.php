<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Where the top-bar module switcher sends the user: back to the page they last
 * viewed in the target module, otherwise to that module's dashboard.
 */
final class ModuleLanding
{
    private const SESSION_KEY = 'module_last_urls';

    /** Context key => route name of the module dashboard. */
    private const DASHBOARDS = [
        'personnel' => 'filament.admin.pages.dashboard',
        'infrastructure' => 'filament.admin.pages.infrastructure-dashboard',
        'reports' => 'filament.admin.pages.report-builder',
    ];

    /** Remember a successfully rendered page as the last one of a module. */
    public static function remember(Request $request, string $module): void
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->header('X-Livewire') !== null) {
            return;
        }

        $path = '/'.ltrim($request->path(), '/');
        if (str_starts_with($path, '/livewire') || str_starts_with($path, '/admin/switch-module')) {
            return;
        }

        $request->session()->put(self::SESSION_KEY.'.'.$module, $request->getRequestUri());
    }

    /** Relative URL to open when switching to $module. */
    public static function urlFor(Request $request, string $module): ?string
    {
        $last = $request->session()->get(self::SESSION_KEY.'.'.$module);
        if (is_string($last) && str_starts_with($last, '/') && ! str_starts_with($last, '//')) {
            return $last;
        }

        $route = self::DASHBOARDS[$module] ?? null;

        return $route && Route::has($route)
            ? route($route, absolute: false)
            : null;
    }
}
