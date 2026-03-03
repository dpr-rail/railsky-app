<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamCertificateLayout extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_type_id',
        'name',
        'description',
        'layout_config',
        'competency_display_config',
        'header_html',
        'footer_html',
        'is_active',
    ];

    protected $casts = [
        'layout_config' => 'array',
        'competency_display_config' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Default competency display configuration
     */
    public static function getDefaultCompetencyDisplayConfig(): array
    {
        return [
            'show_competencies' => true,
            'display_style' => 'list', // 'list', 'table', 'grouped'
            'show_assessment_date' => true,
            'show_examiner_name' => false,
            'show_assessment_notes' => false,
            'competency_section_title' => 'Nachgewiesene Kompetenzen',
            'group_by_exam_part' => false,
            'show_pass_fail_status' => true,
            'custom_template' => null, // For advanced customization
        ];
    }

    /**
     * Get merged competency display config with defaults
     */
    public function getCompetencyDisplayConfig(): array
    {
        return array_merge(
            static::getDefaultCompetencyDisplayConfig(),
            $this->competency_display_config ?? []
        );
    }

    /**
     * Get the exam type this layout belongs to
     */
    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    /**
     * Get the certificates using this layout
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(ExamCertificate::class);
    }

    /**
     * Scope to only active layouts
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
