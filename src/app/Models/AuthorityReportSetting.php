<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuthorityReportSetting extends Model
{
    protected $fillable = [
        'authority_email',
        'competence_check_interval_months',
        'retention_period_years',
        'contact_person_first_name',
        'contact_person_last_name',
        'contact_person_phone',
        'contact_person_mobile',
        'contact_person_fax',
        'contact_person_email',
        'employment_declaration_template',
        'competence_check_template',
        'certificate_proof_template',
        'employment_declaration_field_mapping',
        'competence_check_field_mapping',
        'certificate_proof_field_mapping',
    ];

    protected $casts = [
        'competence_check_interval_months' => 'integer',
        'retention_period_years' => 'integer',
        'employment_declaration_field_mapping' => 'array',
        'competence_check_field_mapping' => 'array',
        'certificate_proof_field_mapping' => 'array',
    ];


    /**
     * Get formatted interval description
     */
    public function getIntervalDescriptionAttribute(): string
    {
        $months = $this->competence_check_interval_months;
        if ($months === 12) {
            return '1 Jahr';
        } elseif ($months % 12 === 0) {
            return ($months / 12) . ' Jahre';
        } else {
            return $months . ' Monate';
        }
    }

    /**
     * Boot model and auto-create for new tenants
     */
    protected static function boot()
    {
        parent::boot();

        // Validation rules
        static::creating(function ($setting) {
            if (empty($setting->authority_email) || !filter_var($setting->authority_email, FILTER_VALIDATE_EMAIL)) {
                throw new \InvalidArgumentException('Valid authority email is required');
            }

            if ($setting->competence_check_interval_months < 1 || $setting->retention_period_years < 1) {
                throw new \InvalidArgumentException('Intervals and retention periods must be positive integers');
            }
        });

        static::updating(function ($setting) {
            if (empty($setting->authority_email) || !filter_var($setting->authority_email, FILTER_VALIDATE_EMAIL)) {
                throw new \InvalidArgumentException('Valid authority email is required');
            }

            if ($setting->competence_check_interval_months < 1 || $setting->retention_period_years < 1) {
                throw new \InvalidArgumentException('Intervals and retention periods must be positive integers');
            }
        });
    }
}
