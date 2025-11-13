<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DebugTenancy
{
    public function handle(Request $request, Closure $next)
    {
        $isLoginAttempt = $request->isMethod('POST') && str_contains($request->url(), '/login');

        Log::info('DEBUG TENANCY', [
            'method' => $request->method(),
            'url' => $request->url(),
            'host' => $request->getHost(),
            'is_login_attempt' => $isLoginAttempt,
            'tenant_initialized' => tenancy()->initialized,
            'tenant_id' => tenancy()->tenant?->id ?? 'NONE',
            'current_db' => DB::connection()->getDatabaseName(),
            'default_connection' => config('database.default'),
            'auth_check' => Auth::check(),
            'user_id' => Auth::id(),
        ]);

        if ($isLoginAttempt) {
            Log::info('LOGIN ATTEMPT', [
                'email' => $request->input('email'),
                'has_password' => ! empty($request->input('password')),
            ]);
        }

        $response = $next($request);

        if ($isLoginAttempt) {
            Log::info('AFTER LOGIN', [
                'auth_check' => Auth::check(),
                'user_id' => Auth::id(),
                'response_status' => $response->getStatusCode(),
            ]);
        }

        return $response;
    }
}
