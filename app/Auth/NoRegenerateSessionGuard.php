<?php

namespace App\Auth;

use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Custom SessionGuard that does NOT regenerate session on login.
 *
 * This works around Livewire cookie issues in multi-tenancy.
 *
 * SECURITY WARNING: This makes the app vulnerable to session fixation attacks.
 * Use only for development or ensure other security measures are in place.
 */
class NoRegenerateSessionGuard extends SessionGuard
{
    /**
     * Log a user into the application.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable  $user
     * @param  bool  $remember
     * @return void
     */
    public function login($user, $remember = false)
    {
        $this->updateSession($user->getAuthIdentifier());

        // If the user should be permanently "remembered" by the application we will
        // queue a permanent cookie that contains the encrypted copy of the user
        // identifier. We will then decrypt this on each request to retrieve user.
        if ($remember) {
            $this->ensureRememberTokenIsSet($user);

            $this->queueRecallCookie($user);
        }

        // Fire the login event for listeners
        $this->fireLoginEvent($user, $remember);

        $this->setUser($user);

        // NOTE: We do NOT call $this->session->regenerate() here!
        // This is the key difference from the parent class.
    }

    /**
     * Log a user into the application without firing the Login event.
     *
     * Required by lab404/laravel-impersonate: the stock SessionGuard doesn't
     * define this method, so calling it silently throws a BadMethodCallException
     * (via the Macroable trait) that ImpersonateManager::take() swallows —
     * leaving the "impersonated_by" session flag set without ever switching
     * the authenticated user.
     */
    public function quietLogin(Authenticatable $user): void
    {
        $this->updateSession($user->getAuthIdentifier());

        $this->setUser($user);
    }

    /**
     * Logout the user without updating remember_token and without firing the Logout event.
     */
    public function quietLogout(): void
    {
        $this->clearUserDataFromStorage();

        $this->user = null;

        $this->loggedOut = true;
    }
}
