<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Signal extends Model
{
    protected $fillable = ['tenant_id', 'track_id', 'name', 'type', 'position'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function track()
    {
        return $this->belongsTo(Track::class);
    }
}
