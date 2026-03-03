<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Train path orders from railway operators (EVU).
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTrainPathOrder extends Model
{
    use SoftDeletes;

    protected $table = 'inf_train_path_orders';

    const STATUS_DRAFT = 'draft';

    const STATUS_REQUESTED = 'requested';

    const STATUS_CONFIRMED = 'confirmed';

    const STATUS_PARTIALLY_CONFIRMED = 'partially_confirmed';

    const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'line_id',
        'railway_operator_id',
        'order_number',
        'title',
        'status',
        'requested_at',
        'confirmed_at',
        'notes',
        'created_by_id',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    // ========================================
    // Boot
    // ========================================

    protected static function booted(): void
    {
        static::creating(function (InfTrainPathOrder $order) {
            if (! $order->order_number) {
                $order->order_number = static::generateOrderNumber();
            }
        });
    }

    // ========================================
    // Relationships
    // ========================================

    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    public function railwayOperator(): BelongsTo
    {
        return $this->belongsTo(InfRailwayOperator::class, 'railway_operator_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function trainPaths(): HasMany
    {
        return $this->hasMany(InfTrainPath::class, 'order_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    // ========================================
    // Helpers
    // ========================================

    private static function generateOrderNumber(): string
    {
        $year = now()->format('Y');
        $count = static::whereYear('created_at', $year)->count() + 1;

        return "BO-{$year}-".str_pad($count, 4, '0', STR_PAD_LEFT);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => __('railsky.timetable.order_status.draft'),
            self::STATUS_REQUESTED => __('railsky.timetable.order_status.requested'),
            self::STATUS_CONFIRMED => __('railsky.timetable.order_status.confirmed'),
            self::STATUS_PARTIALLY_CONFIRMED => __('railsky.timetable.order_status.partially_confirmed'),
            self::STATUS_REJECTED => __('railsky.timetable.order_status.rejected'),
            default => $this->status,
        };
    }
}
