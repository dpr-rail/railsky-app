<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $fillable = [
        'name',
        'key',
        'scopes',
        'last_used_at',
        'expires_at',
        'is_active',
    ];

    protected $casts = [
        'scopes' => 'array',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'key',
    ];

    /**
     * Generate a new API key
     */
    public static function generate(string $name, ?array $scopes = null, ?\DateTime $expiresAt = null): array
    {
        $plainTextKey = 'rsk_' . Str::random(40); // rsk = railsky
        $hashedKey = hash('sha256', $plainTextKey);

        $apiKey = self::create([
            'name' => $name,
            'key' => $hashedKey,
            'scopes' => $scopes,
            'expires_at' => $expiresAt,
            'is_active' => true,
        ]);

        return [
            'api_key' => $apiKey,
            'plain_text_key' => $plainTextKey,
        ];
    }

    /**
     * Find API key by plain text key
     */
    public static function findByPlainTextKey(string $plainTextKey): ?self
    {
        $hashedKey = hash('sha256', $plainTextKey);

        return self::where('key', $hashedKey)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->first();
    }

    /**
     * Check if API key has a specific scope
     */
    public function hasScope(string $scope): bool
    {
        if (empty($this->scopes)) {
            return true; // No scopes = full access
        }

        return in_array($scope, $this->scopes) || in_array('*', $this->scopes);
    }

    /**
     * Update last used timestamp
     */
    public function markAsUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }

    /**
     * Check if API key is valid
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
     * Revoke API key
     */
    public function revoke(): void
    {
        $this->update(['is_active' => false]);
    }

}
