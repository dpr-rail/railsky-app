<?php

namespace App\Http\Middleware;

use App\Support\ModuleLanding;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Stores the last page viewed per module so the module switcher can return to it. */
class RememberModulePage
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->isSuccessful() && $request->hasSession()) {
            try {
                ModuleLanding::remember($request, current_module_context());
            } catch (\Throwable) {
                // never break a page view because of this convenience
            }
        }

        return $response;
    }
}
