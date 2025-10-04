<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\ImagickImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class TwoFactorAuthenticationController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        if ($user->google2fa_enabled) {
            return view('auth.two-factor.enabled', compact('user'));
        }

        $google2fa = new Google2FA();

        // Generate secret key if not exists
        if (!$user->google2fa_secret) {
            $user->google2fa_secret = $google2fa->generateSecretKey();
            $user->save();
        }

        // Generate QR code
        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $user->google2fa_secret
        );

        $writer = new Writer(
            new ImageRenderer(
                new RendererStyle(400),
                new ImagickImageBackEnd()
            )
        );

        $qrCode = base64_encode($writer->writeString($qrCodeUrl));

        return view('auth.two-factor.setup', compact('user', 'qrCode'));
    }

    public function enable(Request $request)
    {
        $request->validate([
            'code' => 'required',
        ]);

        $user = $request->user();
        $google2fa = new Google2FA();

        $valid = $google2fa->verifyKey($user->google2fa_secret, $request->code);

        if ($valid) {
            $user->google2fa_enabled = true;
            $user->save();

            return redirect()->back()->with('success', 'Two-Factor Authentication has been enabled!');
        }

        return redirect()->back()->withErrors(['code' => 'Invalid verification code, please try again.']);
    }

    public function disable(Request $request)
    {
        $request->validate([
            'password' => 'required|current_password',
        ]);

        $user = $request->user();
        $user->google2fa_enabled = false;
        $user->google2fa_secret = null;
        $user->save();

        return redirect()->back()->with('success', 'Two-Factor Authentication has been disabled!');
    }
}