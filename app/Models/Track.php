<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Track extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'track_id',
        'name',
        'description',
        'track_type',
        'length',
        'gauge',
        'max_speed',
        'electrification_type',
        'status',
        'operational_point_from',
        'operational_point_to',
        'geometry',
        'metadata',
    ];

    protected $casts = [
        'length' => 'decimal:2',
        'max_speed' => 'integer',
        'geometry' => 'array',
        'metadata' => 'array',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function operationalPointFrom()
    {
        return $this->belongsTo(OperationalPoint::class, 'operational_point_from');
    }

    public function operationalPointTo()
    {
        return $this->belongsTo(OperationalPoint::class, 'operational_point_to');
    }

    public function signals()
    {
        return $this->hasMany(Signal::class);
    }

    public function switches()
    {
        return $this->hasMany(RailwaySwitch::class);
    }
}
