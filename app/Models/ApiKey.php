<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * This model lives in the CENTRAL database (landlord)
     * NOT in tenant databases!
     */
    protected $connection = 'pgsql';

    protected $fillable = [
        'tenant_id',
        'created_by_user_id',
        'name',
        'key_hash',
        'key_prefix',
        'allowed_modules',
        'permissions',
        'ip_whitelist',
        'rate_limit',
        'is_active',
        'last_used_at',
        'expires_at',
        'notes',
    ];

    protected $casts = [
        'allowed_modules' => 'array',
        'permissions' => 'array',
        'ip_whitelist' => 'array',
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected $hidden = [
        'key_hash',
    ];

    /**
     * Relationships
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Generate a new API key with proper hashing
     *
     * @return array ['api_key' => ApiKey, 'plain_text_key' => string]
     */
    public static function generate(
        int $tenantId,
        int $createdByUserId,
        string $name,
        array $allowedModules,
        ?array $permissions = null,
        ?array $ipWhitelist = null,
        int $rateLimit = 1000,
        ?\DateTime $expiresAt = null,
        ?string $notes = null
    ): array {
        // Generate random key with railsky prefix
        $plainTextKey = 'rsk_' . Str::random(48); // rsk = railsky

        // Extract prefix for display/search
        $keyPrefix = substr($plainTextKey, 0, 12); // "rsk_" + 8 chars

        // Hash the key using bcrypt (more secure than sha256 for passwords)
        $keyHash = Hash::make($plainTextKey);

        $apiKey = self::create([
            'tenant_id' => $tenantId,
            'created_by_user_id' => $createdByUserId,
            'name' => $name,
            'key_hash' => $keyHash,
            'key_prefix' => $keyPrefix,
            'allowed_modules' => $allowedModules,
            'permissions' => $permissions ?? ['read', 'write'],
            'ip_whitelist' => $ipWhitelist,
            'rate_limit' => $rateLimit,
            'expires_at' => $expiresAt,
            'notes' => $notes,
            'is_active' => true,
        ]);

        return [
            'api_key' => $apiKey,
            'plain_text_key' => $plainTextKey,
        ];
    }

    /**
     * Find API key by plain text key and verify it
     */
    public static function findByPlainTextKey(string $plainTextKey): ?self
    {
        // Extract prefix for faster lookup
        $keyPrefix = substr($plainTextKey, 0, 12);

        // Find all keys with matching prefix
        $candidates = self::where('key_prefix', $keyPrefix)
            ->where('is_active', true)
            ->get();

        // Check each candidate with Hash::check (secure timing-safe comparison)
        foreach ($candidates as $candidate) {
            if (Hash::check($plainTextKey, $candidate->key_hash)) {
                // Check expiration
                if ($candidate->expires_at && $candidate->expires_at->isPast()) {
                    return null;
                }
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Check if API key has access to a specific module
     */
    public function hasModuleAccess(string $moduleCode): bool
    {
        if (empty($this->allowed_modules)) {
            return false; // No modules = no access
        }

        return in_array($moduleCode, $this->allowed_modules) || in_array('*', $this->allowed_modules);
    }

    /**
     * Check if API key has a specific permission
     */
    public function hasPermission(string $permission): bool
    {
        if (empty($this->permissions)) {
            return true; // No restrictions = full access
        }

        return in_array($permission, $this->permissions) || in_array('*', $this->permissions);
    }

    /**
     * Check if IP address is whitelisted
     */
    public function isIpAllowed(string $ip): bool
    {
        if (empty($this->ip_whitelist)) {
            return true; // No whitelist = all IPs allowed
        }

        foreach ($this->ip_whitelist as $allowedIp) {
            // Support CIDR notation and wildcard matching
            if ($this->ipMatches($ip, $allowedIp)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Match IP address against pattern (supports CIDR and wildcards)
     */
    private function ipMatches(string $ip, string $pattern): bool
    {
        // Exact match
        if ($ip === $pattern) {
            return true;
        }

        // CIDR notation
        if (strpos($pattern, '/') !== false) {
            [$subnet, $mask] = explode('/', $pattern);
            $ipLong = ip2long($ip);
            $subnetLong = ip2long($subnet);
            $maskLong = -1 << (32 - (int)$mask);
            return ($ipLong & $maskLong) === ($subnetLong & $maskLong);
        }

        // Wildcard matching (e.g., 192.168.*.*)
        $pattern = str_replace('.', '\.', $pattern);
        $pattern = str_replace('*', '.*', $pattern);
        return preg_match('/^' . $pattern . '$/', $ip) === 1;
    }

    /**
     * Update last used timestamp
     */
    public function markAsUsed(): void
    {
        // Use updateQuietly to avoid triggering observers/events for performance
        $this->updateQuietly(['last_used_at' => now()]);
    }

    /**
     * Check if API key is valid (active and not expired)
     */
    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Revoke API key (soft deactivation)
     */
    public function revoke(): void
    {
        $this->update(['is_active' => false]);
    }

    /**
     * Get subscription-authorized modules for this key's tenant
     */
    public function getAuthorizedModules(): array
    {
        $authorizedModules = [];

        foreach ($this->allowed_modules as $moduleCode) {
            // Map module codes to their API feature codes
            $apiFeatureCode = $this->getApiFeatureCode($moduleCode);

            // Check if tenant has active subscription for this API feature
            if ($this->tenant->hasFeature($apiFeatureCode)) {
                $authorizedModules[] = $moduleCode;
            }
        }

        return $authorizedModules;
    }

    /**
     * Map module code to API feature code
     */
    private function getApiFeatureCode(string $moduleCode): string
    {
        return match ($moduleCode) {
            'personnel_management', 'personal_management' => 'personnel_api',
            'infrastructure_management' => 'infrastructure_api',
            default => $moduleCode . '_api',
        };
    }

    /**
     * Check if key has authorization for module (subscription check)
     */
    public function isAuthorizedForModule(string $moduleCode): bool
    {
        // First check if key is configured for this module
        if (!$this->hasModuleAccess($moduleCode)) {
            return false;
        }

        // Then check if tenant has active subscription
        return in_array($moduleCode, $this->getAuthorizedModules());
    }

    /**
     * Get display name with prefix for UI
     */
    public function getDisplayNameAttribute(): string
    {
        return "{$this->name} ({$this->key_prefix}...)";
    }

    /**
     * Get masked key for display
     */
    public function getMaskedKeyAttribute(): string
    {
        return $this->key_prefix . str_repeat('*', 44);
    }

    /**
     * Check if key is expiring soon (within 30 days)
     */
    public function isExpiringSoon(): bool
    {
        if (!$this->expires_at) {
            return false;
        }

        return $this->expires_at->isFuture() && $this->expires_at->diffInDays(now()) <= 30;
    }

    /**
     * Get days until expiration
     */
    public function daysUntilExpiration(): ?int
    {
        if (!$this->expires_at) {
            return null;
        }

        if ($this->expires_at->isPast()) {
            return 0;
        }

        return $this->expires_at->diffInDays(now());
    }
}
