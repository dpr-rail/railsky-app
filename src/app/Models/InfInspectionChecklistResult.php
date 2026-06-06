<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Infrastructure Inspection Checklist Result Model
 *
 * Stores the outcome of a single checklist item for a specific element during an inspection.
 * The element_id distinguishes results when the same checklist item applies to multiple instances.
 *
 * Module: Infrastructure
 */
class InfInspectionChecklistResult extends Model
{
    use HasFactory;

    protected $table = 'inf_inspection_checklist_results';

    const RESULT_OK = 'ok';

    const RESULT_NOK = 'nok';

    const RESULT_NA = 'not_applicable';

    const STATUS_OK = 'ok';

    const STATUS_SR100 = 'sr100';

    const STATUS_SRLIM = 'srlim';

    protected $fillable = [
        'inspection_execution_id',
        'checklist_item_id',
        'element_id',
        'result',
        'measurement_value',
        'measurement_status',
        'comment',
        'photos',
        'documents',
        'auto_defect_id',
        'defect_declined_reason',
    ];

    protected $casts = [
        'measurement_value' => 'decimal:4',
        'photos' => 'array',
        'documents' => 'array',
    ];

    public function inspectionExecution(): BelongsTo
    {
        return $this->belongsTo(InfInspectionExecution::class, 'inspection_execution_id');
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(InfInspectionChecklistItem::class, 'checklist_item_id');
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'element_id');
    }

    public function autoDefect(): BelongsTo
    {
        return $this->belongsTo(InfDefect::class, 'auto_defect_id');
    }
}
