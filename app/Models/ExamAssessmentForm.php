<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamAssessmentForm extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_type_id',
        'name',
        'description',
        'schema',
        'requires_all_examiners_approval',
        'requires_manager_approval',
        'is_active',
    ];

    protected $casts = [
        'schema' => 'array',
        'requires_all_examiners_approval' => 'boolean',
        'requires_manager_approval' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Get the exam type this form belongs to
     */
    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    /**
     * Get the assessments using this form
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(ExamAssessment::class);
    }

    /**
     * Get the competency mappings for this form
     */
    public function competencyMappings(): HasMany
    {
        return $this->hasMany(ExamAssessmentFormCompetency::class);
    }

    /**
     * Get the competencies (qualification types) assessed by this form
     */
    public function competencies(): BelongsToMany
    {
        return $this->belongsToMany(
            QualificationType::class,
            'exam_assessment_form_competencies',
            'exam_assessment_form_id',
            'qualification_type_id'
        )
            ->withPivot(['schema_field_key', 'assessment_criteria', 'display_order'])
            ->withTimestamps()
            ->orderByPivot('display_order');
    }

    /**
     * Scope to only active forms
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get schema field definition by key
     */
    public function getSchemaField(string $fieldKey): ?array
    {
        $schema = $this->schema ?? [];
        foreach ($schema as $field) {
            if (($field['field_name'] ?? null) === $fieldKey) {
                return $field;
            }
        }

        return null;
    }

    /**
     * Evaluate if a single field passes based on its criteria
     */
    public function evaluateFieldPassing(string $fieldKey, $value, bool $hasOperationalDanger = false): bool
    {
        // Operational danger always means failure
        if ($hasOperationalDanger) {
            return false;
        }

        $field = $this->getSchemaField($fieldKey);
        if (! $field) {
            return true; // Field not found, assume pass
        }

        // If no passing criterion defined, assume pass
        if (empty($field['has_passing_criterion'])) {
            return true;
        }

        $criterionType = $field['passing_criterion_type'] ?? null;
        $threshold = $field['passing_threshold'] ?? null;
        $passingOptions = $field['passing_options'] ?? '';

        return match ($criterionType) {
            'minimum_value' => is_numeric($value) && $value >= (float) $threshold,
            'maximum_value' => is_numeric($value) && $value <= (float) $threshold,
            'must_be_true' => filter_var($value, FILTER_VALIDATE_BOOLEAN) === true,
            'must_be_false' => filter_var($value, FILTER_VALIDATE_BOOLEAN) === false,
            'specific_options' => $this->isPassingOption($value, $passingOptions),
            default => true,
        };
    }

    /**
     * Check if selected option is in passing options list
     */
    protected function isPassingOption($value, string $passingOptions): bool
    {
        $options = array_map('trim', explode("\n", $passingOptions));

        return in_array($value, $options, true);
    }

    /**
     * Check if all competencies in assessment data pass
     */
    public function evaluateCompetencies(array $assessmentData): array
    {
        $results = [];

        foreach ($this->competencyMappings()->ordered()->get() as $mapping) {
            $fieldKey = $mapping->schema_field_key;
            $passed = true;
            $hasOperationalDanger = false;
            $operationalDangerReason = null;

            // If a specific field key is defined, check that field
            if ($fieldKey && isset($assessmentData[$fieldKey])) {
                $value = $assessmentData[$fieldKey];

                // Check for operational danger flag
                $dangerKey = $fieldKey.'_operational_danger';
                $dangerReasonKey = $fieldKey.'_operational_danger_reason';

                if (! empty($assessmentData[$dangerKey])) {
                    $hasOperationalDanger = true;
                    $operationalDangerReason = $assessmentData[$dangerReasonKey] ?? null;
                    $passed = false;
                } else {
                    $passed = $this->evaluateFieldPassing($fieldKey, $value);
                }
            }

            $results[] = [
                'qualification_type_id' => $mapping->qualification_type_id,
                'qualification_type_name' => $mapping->qualificationType->name ?? 'Unknown',
                'field_key' => $fieldKey,
                'passed' => $passed,
                'has_operational_danger' => $hasOperationalDanger,
                'operational_danger_reason' => $operationalDangerReason,
            ];
        }

        return $results;
    }

    /**
     * Check if assessment passes all required competencies
     */
    public function assessmentPasses(array $assessmentData): bool
    {
        $results = $this->evaluateCompetencies($assessmentData);

        // All competencies must pass
        foreach ($results as $result) {
            if (! $result['passed']) {
                return false;
            }
        }

        return true;
    }

    /**
     * Derive the overall result of an assessment from its data.
     *
     * - `pending`: a required field has no value yet
     * - `failed`: operational danger flagged on any field, a field with a passing
     *   criterion does not meet it, or a mapped competency does not pass
     * - `passed`: otherwise
     *
     * The mobile app uses the same rules for its live preview; the server is
     * authoritative and recomputes the result on every save.
     */
    public function evaluateResult(array $assessmentData): string
    {
        $schema = $this->schema ?? [];

        foreach ($schema as $field) {
            $key = $field['field_name'] ?? null;
            if (! $key || empty($field['required'])) {
                continue;
            }

            $value = $assessmentData[$key] ?? null;
            $isBoolean = in_array($field['field_type'] ?? null, ['checkbox'], true);
            $isEmpty = $value === null || $value === '' || $value === [];

            if ($isEmpty && ! $isBoolean) {
                return 'pending';
            }
        }

        foreach ($schema as $field) {
            $key = $field['field_name'] ?? null;
            if (! $key) {
                continue;
            }

            if (! empty($assessmentData[$key.'_operational_danger'])) {
                return 'failed';
            }

            if (! empty($field['has_passing_criterion'])
                && array_key_exists($key, $assessmentData)
                && ! $this->evaluateFieldPassing($key, $assessmentData[$key])
            ) {
                return 'failed';
            }
        }

        return $this->assessmentPasses($assessmentData) ? 'passed' : 'failed';
    }

    /**
     * Check if any field has operational danger flagged
     */
    public function hasOperationalDanger(array $assessmentData): bool
    {
        $results = $this->evaluateCompetencies($assessmentData);

        foreach ($results as $result) {
            if ($result['has_operational_danger']) {
                return true;
            }
        }

        return false;
    }
}
