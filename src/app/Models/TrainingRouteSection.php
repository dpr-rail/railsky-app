<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingRouteSection extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'training_route_id',
        'name',
        'code',
        'sequence',
        'sort_order',
        'length_km',
        'description',
        'metadata',
    ];

    protected $casts = [
        'sequence' => 'integer',
        'sort_order' => 'integer',
        'length_km' => 'decimal:2',
        'metadata' => 'array',
    ];

    /**
     * Get the route this section belongs to
     */
    public function trainingRoute(): BelongsTo
    {
        return $this->belongsTo(TrainingRoute::class);
    }

    /**
     * Get the assignment route/location items for this section
     */
    public function assignmentRouteLocationItems(): HasMany
    {
        return $this->hasMany(TrainingAssignmentRouteLocationItem::class);
    }

    /**
     * Get the learning records for this section
     */
    public function learningRecords(): HasMany
    {
        return $this->hasMany(TrainingRouteLocationLearningRecord::class);
    }
}
