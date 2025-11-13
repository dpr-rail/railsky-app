<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthentication
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Skip if 2FA is not enabled for the user
        if (! $user || ! $user->google2fa_enabled) {
            return $next($request);
        }

        // Skip if already verified in this session
        if ($request->session()->has('2fa_verified')) {
            return $next($request);
        }

        // If verification code is provided, validate it
        if ($request->has('2fa_code')) {
            $google2fa = new Google2FA;
            $valid = $google2fa->verifyKey($user->google2fa_secret, $request->input('2fa_code'));

            if ($valid) {
                $request->session()->put('2fa_verified', true);

                return $next($request);
            }

            return redirect()->route('2fa.verify')->withErrors(['code' => 'Invalid verification code']);
        }

        // Redirect to 2FA verification page
        return redirect()->route('2fa.verify');
    }
}
