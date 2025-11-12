<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

class TenantUserProvider extends EloquentUserProvider
{
    /**
     * Retrieve a user by their unique identifier.
     */
    public function retrieveById($identifier)
    {
        // Ensure we're using the tenant database connection
        $this->ensureTenantConnection();
        
        return parent::retrieveById($identifier);
    }

    /**
     * Retrieve a user by their unique identifier and "remember me" token.
     */
    public function retrieveByToken($identifier, $token)
    {
        // Ensure we're using the tenant database connection
        $this->ensureTenantConnection();
        
        return parent::retrieveByToken($identifier, $token);
    }

    /**
     * Retrieve a user by the given credentials.
     */
    public function retrieveByCredentials(array $credentials)
    {
        // Ensure we're using the tenant database connection
        $this->ensureTenantConnection();

        // Debug logging
        \Log::info('TenantUserProvider::retrieveByCredentials', [
            'credentials' => array_keys($credentials),
            'tenancy_initialized' => tenancy()->initialized,
            'current_connection' => config('database.default'),
            'tenant_id' => tenancy()->initialized ? tenancy()->tenant->id : null,
        ]);

        $user = parent::retrieveByCredentials($credentials);

        \Log::info('TenantUserProvider::retrieveByCredentials result', [
            'user_found' => $user ? true : false,
            'user_email' => $user ? $user->email : null,
        ]);

        return $user;
    }

    /**
     * Validate a user against the given credentials.
     */
    public function validateCredentials(Authenticatable $user, array $credentials)
    {
        $plain = $credentials['password'];

        \Log::info('TenantUserProvider::validateCredentials', [
            'user_id' => $user->getAuthIdentifier(),
            'user_email' => $user->email ?? 'N/A',
            'password_provided' => !empty($plain),
            'password_value' => $plain, // LOG THE ACTUAL PASSWORD FOR DEBUGGING
            'password_length' => strlen($plain),
            'hash_starts_with' => substr($user->getAuthPassword(), 0, 20),
        ]);

        $result = parent::validateCredentials($user, $credentials);

        \Log::info('TenantUserProvider::validateCredentials result', [
            'valid' => $result,
            'manual_check' => \Hash::check($plain, $user->getAuthPassword()),
        ]);

        return $result;
    }

    /**
     * Ensure the model uses the tenant database connection
     */
    protected function ensureTenantConnection(): void
    {
        // Check if tenancy is initialized
        if (tenancy()->initialized) {
            // The DatabaseTenancyBootstrapper already switched the default connection
            // to 'tenant', so we don't need to do anything here.
            // The Eloquent model will automatically use the default connection.
        }
    }
}
