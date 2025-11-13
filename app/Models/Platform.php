<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Platform extends Model
{
    protected $fillable = ['tenant_id', 'operational_point_id', 'name', 'length', 'height'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function operationalPoint()
    {
        return $this->belongsTo(OperationalPoint::class);
    }
}
