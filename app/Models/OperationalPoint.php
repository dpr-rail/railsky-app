<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OperationalPoint extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'operational_point_id',
        'name',
        'description',
        'type',
        'uic_code',
        'latitude',
        'longitude',
        'country_code',
        'time_zone',
        'status',
        'operational_type',
        'infrastructure_manager',
        'metadata',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'metadata' => 'array',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function tracksFrom()
    {
        return $this->hasMany(Track::class, 'operational_point_from');
    }

    public function tracksTo()
    {
        return $this->hasMany(Track::class, 'operational_point_to');
    }

    public function platforms()
    {
        return $this->hasMany(Platform::class);
    }
}
