<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Socialite\OidcProvider;
use Laravel\Socialite\Contracts\Factory;

class SsoService
{
    public const KEYS = ['issuer', 'client_id', 'client_secret', 'scopes', 'button_label', 'allow_password_login'];

    public function get(string $key, $default = null)
    {
        return SystemSetting::get('sso.'.$key, $default);
    }

    public function isConfigured(): bool
    {
        return $this->get('issuer') && $this->get('client_id') && $this->get('client_secret');
    }

    /** Feature switched on in module settings AND configured. */
    public function isEnabled(): bool
    {
        return app(ModuleAccessService::class)->isFeatureEnabled('sso') && $this->isConfigured();
    }

    public function passwordLoginAllowed(): bool
    {
        return ! $this->isEnabled() || filter_var($this->get('allow_password_login', true), FILTER_VALIDATE_BOOLEAN);
    }

    public function driver(): OidcProvider
    {
        $scopes = array_filter(preg_split('/[\s,]+/', (string) $this->get('scopes', 'openid profile email')));

        /** @var OidcProvider $driver */
        $driver = app(Factory::class)->buildProvider(OidcProvider::class, [
            'client_id' => $this->get('client_id'),
            'client_secret' => $this->get('client_secret'),
            'redirect' => url('/auth/sso/callback'),
        ]);

        return $driver->setIssuer($this->get('issuer'))->setScopes($scopes);
    }
}
