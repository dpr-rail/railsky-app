<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActionPlanTaskType extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'employee_action_plan_task_types';

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'name_de',
        'description',
        'description_de',
        'category',
        'default_verification_criteria',
        'default_estimated_hours',
        'requires_approval_by_default',
        'responsible_role',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'default_verification_criteria' => 'array',
        'default_estimated_hours' => 'integer',
        'requires_approval_by_default' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    // Categories
    const CATEGORIES = [
        'mandatory' => 'Verpflichtend',
        'optional' => 'Optional',
        'conditional' => 'Bedingt',
    ];

    // Responsible Roles
    const RESPONSIBLE_ROLES = [
        'hr_manager' => 'Personalmanager',
        'supervisor' => 'Vorgesetzter',
        'department_head' => 'Abteilungsleiter',
        'safety_officer' => 'Sicherheitsbeauftragter',
        'medical_officer' => 'Betriebsarzt',
        'training_coordinator' => 'Ausbildungskoordinator',
        'compliance_officer' => 'Compliance-Beauftragter',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function actionPlanTasks(): HasMany
    {
        return $this->hasMany(EmployeeActionPlanTask::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopeForTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'de' && $this->name_de
            ? $this->name_de
            : $this->name;
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'de' && $this->description_de
            ? $this->description_de
            : $this->description;
    }
}