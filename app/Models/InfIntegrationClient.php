<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * API client (token) of an external system.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfIntegrationClient extends Model
{
    protected $table = 'inf_integration_clients';

    protected $fillable = [
        'name',
        'token_hash',
        'token_prefix',
        'abilities',
        'is_active',
        'last_used_at',
    ];

    protected $casts = [
        'abilities' => 'array',
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    protected $hidden = ['token_hash'];

    /**
     * Creates a client and returns it with the plain token (shown once).
     *
     * @param  array<int, string>  $abilities
     * @return array{0: self, 1: string}
     */
    public static function issue(string $name, array $abilities = ['occupancy:write']): array
    {
        $plain = 'rsk_'.Str::random(40);
        $client = static::create([
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'token_prefix' => substr($plain, 0, 8),
            'abilities' => $abilities,
            'is_active' => true,
        ]);

        return [$client, $plain];
    }

    public static function findByToken(string $plain): ?self
    {
        return static::where('token_hash', hash('sha256', $plain))->where('is_active', true)->first();
    }

    public function can(string $ability): bool
    {
        return in_array($ability, $this->abilities ?? [], true);
    }
}
