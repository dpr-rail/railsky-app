<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventFactor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'csv_id',
        'code',
        'name',
        'name_de',
        'definition',
        'definition_de',
        'type',
        'broader',
        'top_concept_of',
        'color',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeContributing($query)
    {
        return $query->where('type', 'contributing');
    }

    public function scopeSystemic($query)
    {
        return $query->where('type', 'systemic');
    }
}
