<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingAssignmentContentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_assignment_id',
        'training_content_type_id',
        'required_repetitions',
        'completed_repetitions',
        'modification_reason',
    ];

    protected $casts = [
        'required_repetitions' => 'integer',
        'completed_repetitions' => 'integer',
    ];

    /**
     * Get the training assignment
     */
    public function trainingAssignment(): BelongsTo
    {
        return $this->belongsTo(TrainingAssignment::class);
    }

    /**
     * Get the training content type
     */
    public function trainingContentType(): BelongsTo
    {
        return $this->belongsTo(TrainingContentType::class);
    }

    /**
     * Get the learning records for this item
     */
    public function learningRecords(): HasMany
    {
        return $this->hasMany(TrainingContentLearningRecord::class);
    }

    /**
     * Check if item is completed
     */
    public function isCompleted(): bool
    {
        return $this->completed_repetitions >= $this->required_repetitions;
    }

    /**
     * Get completion percentage
     */
    public function completionPercentage(): int
    {
        if ($this->required_repetitions == 0) {
            return 100;
        }

        return min(100, (int) (($this->completed_repetitions / $this->required_repetitions) * 100));
    }
}
