<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LanguageSkill extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'language',
        'level',
        'certificate',
        'certificate_date',
    ];

    protected $casts = [
        'certificate_date' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
