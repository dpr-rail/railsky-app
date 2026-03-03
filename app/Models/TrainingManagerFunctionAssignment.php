<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingManagerFunctionAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'employee_function_id',
    ];

    /**
     * Get the user (Training Manager)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the employee function
     */
    public function employeeFunction(): BelongsTo
    {
        return $this->belongsTo(EmployeeFunction::class);
    }

    /**
     * Scope by user
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope by function
     */
    public function scopeByFunction($query, int $functionId)
    {
        return $query->where('employee_function_id', $functionId);
    }
}
