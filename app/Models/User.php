<?php

namespace App\Models;

use App\Concerns\Auditable;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Lab404\Impersonate\Models\Impersonate;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasEmailAuthentication
{
    use Auditable, HasApiTokens, HasFactory, HasRoles, Impersonate, Notifiable;

    protected $fillable = [
        'employee_id',
        'name',
        'email',
        'password',
        'user_type', // 'admin', 'user'
        'is_active',
        'google2fa_secret',
        'google2fa_enabled',
        'google2fa_recovery_codes',
        'has_email_authentication',
        'last_login_at',
        'timezone',
        'locale',
        'avatar',
        'signature_path',
        'preferences',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
        'google2fa_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'google2fa_enabled' => 'boolean',
            'google2fa_recovery_codes' => 'encrypted:array',
            'has_email_authentication' => 'boolean',
            'last_login_at' => 'datetime',
            'preferences' => 'array',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function operationalDivisions()
    {
        return $this->belongsToMany(OperationalDivision::class, 'user_operational_divisions')
            ->withPivot('role', 'is_manager')
            ->withTimestamps();
    }

    public function operationalDivisionsWithPermissions()
    {
        return $this->belongsToMany(OperationalDivision::class, 'user_operational_divisions')
            ->withPivot('role', 'permissions', 'is_manager')
            ->withTimestamps();
    }

    /**
     * Get the user's infrastructure line assignments.
     */
    public function infLineAssignments()
    {
        return $this->hasMany(InfUserLineAssignment::class);
    }

    /**
     * Get the infrastructure lines the user has access to.
     */
    public function infLines()
    {
        return $this->belongsToMany(InfLine::class, 'inf_user_line_assignments', 'user_id', 'line_id')
            ->withPivot('role', 'assigned_at', 'assigned_by_id')
            ->withTimestamps();
    }

    public function isTenantAdmin(): bool
    {
        return $this->user_type === 'admin';
    }

    public function canImpersonate(): bool
    {
        return $this->can('impersonate_users');
    }

    public function canBeImpersonated(): bool
    {
        return $this->user_type !== 'admin';
    }

    public function canAccessFilament(): bool
    {
        return $this->is_active && $this->isTenantAdmin();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // Any active user may log into the panel; per-Resource/Page permission
        // gating (HasModuleAccess) controls what they can actually see/do there.
        return $this->is_active;
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    // --- Filament multi-factor authentication ---------------------------------

    public function getAppAuthenticationSecret(): ?string
    {
        // google2fa_enabled guards against legacy unconfirmed secrets.
        return $this->google2fa_enabled ? $this->google2fa_secret : null;
    }

    public function saveAppAuthenticationSecret(?string $secret): void
    {
        $this->forceFill([
            'google2fa_secret' => $secret,
            'google2fa_enabled' => filled($secret),
        ])->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->google2fa_recovery_codes;
    }

    public function saveAppAuthenticationRecoveryCodes(?array $codes): void
    {
        $this->forceFill(['google2fa_recovery_codes' => $codes])->save();
    }

    public function hasEmailAuthentication(): bool
    {
        return (bool) $this->has_email_authentication;
    }

    public function toggleEmailAuthentication(bool $condition): void
    {
        $this->forceFill(['has_email_authentication' => $condition])->save();
    }

    public function has2FAEnabled(): bool
    {
        return $this->google2fa_enabled && ! empty($this->google2fa_secret);
    }

    /**
     * Get signature URL or null
     */
    public function getSignatureUrlAttribute(): ?string
    {
        if (! $this->signature_path) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::url($this->signature_path);
    }

    /**
     * Check if user has uploaded signature
     */
    public function hasSignature(): bool
    {
        return ! empty($this->signature_path) &&
               \Illuminate\Support\Facades\Storage::exists($this->signature_path);
    }
}
