<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Platform extends Model
{
    protected $fillable = ['operational_point_id', 'name', 'length', 'height'];

    public function operationalPoint()
    {
        return $this->belongsTo(OperationalPoint::class);
    }
}
