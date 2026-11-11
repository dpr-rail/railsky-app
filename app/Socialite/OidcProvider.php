<?php

namespace App\Socialite;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User;

/**
 * Minimal generic OpenID Connect provider (authorization code flow) using
 * the issuer's discovery document. User data comes from the userinfo
 * endpoint, called server-side with the freshly issued access token.
 */
class OidcProvider extends AbstractProvider
{
    protected $scopeSeparator = ' ';

    protected string $issuer = '';

    public function setIssuer(string $issuer): static
    {
        $this->issuer = rtrim($issuer, '/');

        return $this;
    }

    /** @return array<string, mixed> */
    public function discovery(): array
    {
        return Cache::remember('oidc_discovery_'.md5($this->issuer), 3600, function () {
            return Http::timeout(10)->throw()->get($this->issuer.'/.well-known/openid-configuration')->json();
        });
    }

    protected function getAuthUrl($state)
    {
        return $this->buildAuthUrlFromBase($this->discovery()['authorization_endpoint'], $state);
    }

    protected function getTokenUrl()
    {
        return $this->discovery()['token_endpoint'];
    }

    protected function getUserByToken($token)
    {
        return Http::withToken($token)->timeout(10)->throw()
            ->get($this->discovery()['userinfo_endpoint'])->json();
    }

    protected function mapUserToObject(array $user)
    {
        return (new User)->setRaw($user)->map([
            'id' => $user['sub'] ?? null,
            'name' => $user['name'] ?? ($user['preferred_username'] ?? null),
            'email' => $user['email'] ?? null,
        ]);
    }
}
