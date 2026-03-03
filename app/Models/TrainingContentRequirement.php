<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingContentRequirement extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_content_type_id',
        'professional_experience_type_id',
        'required_repetitions',
    ];

    protected $casts = [
        'required_repetitions' => 'integer',
    ];

    /**
     * Get the training content type
     */
    public function trainingContentType(): BelongsTo
    {
        return $this->belongsTo(TrainingContentType::class);
    }

    /**
     * Get the professional experience type
     */
    public function professionalExperienceType(): BelongsTo
    {
        return $this->belongsTo(ProfessionalExperienceType::class);
    }
}
