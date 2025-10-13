<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class AdditionalCertificate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'certificate_number',
        'issue_date',
        'expiry_date',
        'issuing_authority',
        'has_class_a',
        'class_b_type',
        'language_skills',
        'additional_information',
        'restrictions',
        'status',
        'notes',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'expiry_date' => 'date',
        'has_class_a' => 'boolean',
        'language_skills' => 'array',
    ];

    // Status Options
    const STATUSES = [
        'in_progress' => 'In Bearbeitung',
        'valid' => 'Gültig',
        'expiring' => 'Läuft ab',
        'expired' => 'Abgelaufen',
        'suspended' => 'Ausgesetzt',
        'revoked' => 'Widerrufen',
    ];

    // Class B Types
    const CLASS_B_TYPES = [
        'B' => 'Klasse B',
        'B1' => 'Klasse B1',
        'B2' => 'Klasse B2',
    ];

    // Common language levels
    const LANGUAGE_LEVELS = [
        'A1' => 'A1 - Anfänger',
        'A2' => 'A2 - Grundkenntnisse',
        'B1' => 'B1 - Fortgeschritten',
        'B2' => 'B2 - Selbständig',
        'C1' => 'C1 - Fachkundig',
        'C2' => 'C2 - Annähernd muttersprachlich',
    ];

    // Common languages
    const LANGUAGES = [
        'DE' => 'Deutsch',
        'EN' => 'Englisch',
        'FR' => 'Französisch',
        'IT' => 'Italienisch',
        'ES' => 'Spanisch',
        'NL' => 'Niederländisch',
        'PL' => 'Polnisch',
        'CS' => 'Tschechisch',
        'AT' => 'Österreichisch',
        'CH' => 'Schweizerdeutsch',
    ];

    /**
     * Relationships
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }


    public function languageSkills(): BelongsToMany
    {
        return $this->belongsToMany(
            LanguageSkill::class,
            'additional_certificate_language_skills',
            'additional_certificate_id',
            'language_skill_id'
        )->withPivot('level')->withTimestamps();
    }

    /**
     * Scopes
     */
    public function scopeValid($query)
    {
        return $query->where('status', 'valid');
    }

    public function scopeExpiring($query, $days = 30)
    {
        return $query->where('status', 'valid')
                    ->where('expiry_date', '<=', Carbon::now()->addDays($days))
                    ->where('expiry_date', '>', Carbon::now());
    }

    public function scopeExpired($query)
    {
        return $query->where('expiry_date', '<', Carbon::now())
                    ->whereIn('status', ['valid', 'expiring']);
    }

    /**
     * Accessors & Mutators
     */
    public function getIsValidAttribute(): bool
    {
        return $this->status === 'valid' &&
               ($this->expiry_date === null || $this->expiry_date->isFuture());
    }

    public function getIsExpiringAttribute(): bool
    {
        return $this->status === 'valid' &&
               $this->expiry_date &&
               $this->expiry_date->isBetween(Carbon::now(), Carbon::now()->addDays(30));
    }

    public function getFormattedLanguageSkillsAttribute(): string
    {
        if (!$this->language_skills || !is_array($this->language_skills)) {
            return '';
        }

        return collect($this->language_skills)
            ->map(function ($skill) {
                $language = self::LANGUAGES[$skill['language']] ?? $skill['language'];
                $level = $skill['level'] ?? '';
                return "{$language}: {$level}";
            })
            ->join(', ');
    }

    public function getClassesDisplayAttribute(): string
    {
        $classes = [];

        if ($this->has_class_a) {
            $classes[] = 'Klasse A';
        }

        if ($this->class_b_type) {
            $classes[] = self::CLASS_B_TYPES[$this->class_b_type] ?? $this->class_b_type;
        }

        return implode(', ', $classes);
    }

    /**
     * Helper Methods
     */
    public function markAsExpiring(): void
    {
        $this->update(['status' => 'expiring']);
    }

    public function markAsExpired(): void
    {
        $this->update(['status' => 'expired']);
    }

    public function renew(Carbon $newExpiryDate): void
    {
        $this->update([
            'expiry_date' => $newExpiryDate,
            'status' => 'valid'
        ]);
    }
}
