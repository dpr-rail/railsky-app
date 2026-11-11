<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RailwaySwitch extends Model
{
    protected $table = 'railway_switches';

    protected $fillable = ['track_id', 'name', 'type', 'position'];

    public function track()
    {
        return $this->belongsTo(Track::class);
    }
}
