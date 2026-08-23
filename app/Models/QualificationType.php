<?php

namespace App\Models;

use App\Models\Concerns\HasFunctionRequirement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class QualificationType extends Model
{
    use HasFactory, HasFunctionRequirement, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'name_de',
        'description',
        'category',
        'additional_certificate_section',
        'validity_months',
        'requires_medical',
        'requires_exam',
        'requirements',
        'required_for_functions',
        'is_active',
    ];

    protected $casts = [
        'requires_medical' => 'boolean',
        'requires_exam' => 'boolean',
        'requirements' => 'array',
        'required_for_functions' => 'array',
        'is_active' => 'boolean',
        'validity_months' => 'integer',
    ];

    public function employeeQualifications(): HasMany
    {
        return $this->hasMany(EmployeeQualification::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    // Categories
    const CATEGORIES = [
        'regular' => 'Regulär',
        'additional_certificate' => 'Zusatzbescheinigung',
    ];

    // Additional Certificate Sections
    const ADDITIONAL_CERTIFICATE_SECTIONS = [
        'vehicles' => 'Fahrzeuge',
        'infrastructure' => 'Infrastruktur',
    ];

    public function scopeForAdditionalCertificate($query)
    {
        return $query->where('category', 'additional_certificate')
            ->whereNotNull('additional_certificate_section');
    }

    public function scopeByAdditionalCertificateSection($query, $section)
    {
        return $query->where('additional_certificate_section', $section);
    }

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'de' && $this->name_de ? $this->name_de : $this->name;
    }
}
