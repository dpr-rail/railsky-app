<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\SsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class SsoController extends Controller
{
    public function __construct(private SsoService $sso) {}

    public function redirect(): RedirectResponse
    {
        abort_unless($this->sso->isEnabled(), 404);

        return $this->sso->driver()->redirect();
    }

    public function callback(): RedirectResponse
    {
        abort_unless($this->sso->isEnabled(), 404);

        try {
            $identity = $this->sso->driver()->user();
        } catch (\Throwable $e) {
            report($e);

            return $this->fail(__('railsky.admin.sso.login_failed'));
        }

        $subject = (string) $identity->getId();
        $email = strtolower((string) $identity->getEmail());
        $raw = $identity->getRaw();

        $account = SocialAccount::where('provider', 'oidc')->where('provider_user_id', $subject)->first();
        $user = $account?->user;

        if (! $user) {
            // First login: link to an existing user by (verified) e-mail only.
            if ($subject === '' || $email === '' || ($raw['email_verified'] ?? true) === false) {
                return $this->fail(__('railsky.admin.sso.no_verified_email'));
            }

            $user = User::whereRaw('lower(email) = ?', [$email])->first();

            if (! $user) {
                app(AuditLogService::class)->logAuth('sso_login_unknown_user', null, $email);

                return $this->fail(__('railsky.admin.sso.no_account'));
            }

            $account = SocialAccount::updateOrCreate(
                ['user_id' => $user->id, 'provider' => 'oidc'],
                ['provider_user_id' => $subject]
            );
        }

        if (! $user->is_active) {
            app(AuditLogService::class)->logAuth('sso_login_inactive_user', $user->id, $user->email);

            return $this->fail(__('railsky.admin.sso.inactive'));
        }

        $account->update(['last_login_at' => now()]);
        $user->update(['last_login_at' => now()]);

        Auth::login($user);
        request()->session()->regenerate();
        // The identity provider is trusted to enforce MFA: Filament only challenges
        // inside its own login form, which SSO does not go through.

        app(AuditLogService::class)->logAuth('sso_login', $user->id, $user->email);

        return redirect()->intended(route('filament.admin.pages.dashboard'));
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('filament.admin.auth.login')->withErrors(['email' => $message]);
    }
}
