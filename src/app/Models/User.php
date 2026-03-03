<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        // 'tenant_id', // Removed - users are now per-tenant database
        'employee_id',
        'name',
        'email',
        'password',
        'user_type', // 'super_admin', 'tenant_admin', 'user'
        'is_active',
        'google2fa_secret',
        'google2fa_enabled',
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
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'google2fa_enabled' => 'boolean',
            'last_login_at' => 'datetime',
            'preferences' => 'array',
        ];
    }

    // Tenant relationship removed in multi-database tenancy
    // Users are stored in tenant-specific databases
    // Use tenancy()->tenant to get current tenant instead
    // public function tenant()
    // {
    //     return $this->belongsTo(Tenant::class);
    // }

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

    public function isSuperAdmin(): bool
    {
        return $this->user_type === 'super_admin';
    }

    public function isTenantAdmin(): bool
    {
        return $this->user_type === 'tenant_admin';
    }

    public function canAccessFilament(): bool
    {
        return $this->is_active && ($this->isSuperAdmin() || $this->isTenantAdmin());
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'super-admin') {
            return $this->isSuperAdmin();
        }

        if ($panel->getId() === 'admin') {
            // In multi-database tenancy, users are already in tenant DB
            // No need to check tenant relationship
            return $this->isTenantAdmin() && $this->is_active;
        }

        return false;
    }

    public function getFilamentName(): string
    {
        return $this->name;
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
