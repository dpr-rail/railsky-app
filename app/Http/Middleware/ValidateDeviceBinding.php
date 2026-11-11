<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class ValidateDeviceBinding
{
    /**
     * Handle an incoming request.
     *
     * Validates that the token is being used from the device it was bound to.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum');

        if (! $user) {
            return $next($request); // No user → Sanctum will return 401
        }

        // Get current token
        $token = $user->currentAccessToken();

        // Only real personal access tokens can be device-bound. A browser session (stateful Sanctum
        // request) yields a TransientToken without a device_id — reading it used to throw a 500.
        if ($token instanceof PersonalAccessToken && $token->device_id) {
            $requestDeviceId = $request->header('X-Device-ID');

            if (! $requestDeviceId || $requestDeviceId !== $token->device_id) {
                // Device mismatch → Log security event
                Log::warning('Device-ID mismatch detected', [
                    'user_id' => $user->id,
                    'token_id' => $token->id,
                    'expected_device_id' => $token->device_id,
                    'provided_device_id' => $requestDeviceId,
                    'ip' => $request->ip(),
                    'endpoint' => $request->path(),
                ]);

                // Revoke token
                $token->delete();

                return response()->json([
                    'error' => 'Device binding validation failed. Token revoked.',
                    'code' => 'DEVICE_MISMATCH',
                    'message' => 'This token can only be used from the device it was created on.',
                ], 401);
            }
        }

        return $next($request);
    }
}
