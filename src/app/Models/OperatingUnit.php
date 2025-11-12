<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OperatingUnit extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'operational_divisions';

    protected $fillable = [
        // No tenant_id in multi-database tenancy
        'name',
        'code',
        'type', // 'eiu' or 'evu'
        'description',
        'address',
        'contact_email',
        'contact_phone',
        'is_primary',
        'status',
        'settings',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'settings' => 'array',
    ];

    // No tenant relationship in multi-database tenancy
    // Use tenancy()->tenant to get current tenant

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_operational_divisions', 'operational_division_id')
                   ->withPivot('role', 'permissions', 'is_manager')
                   ->withTimestamps();
    }

    public function isInfrastructureUnit(): bool
    {
        return $this->type === 'eiu';
    }

    public function isTransportUnit(): bool
    {
        return $this->type === 'evu';
    }
}