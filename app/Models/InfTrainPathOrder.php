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

    const STATUS_OPEN = 'open';

    const STATUS_OFFERED = 'offered';

    const STATUS_CONFIRMED = 'confirmed';

    const STATUS_PARTIALLY_CONFIRMED = 'partially_confirmed';

    const STATUS_REJECTED = 'rejected';

    const STATUS_CANCELLED = 'cancelled';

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
        'trassenflix_order_id',
        'trassenflix_source',
        'trassenflix_no_offer',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'trassenflix_source' => 'boolean',
        'trassenflix_no_offer' => 'boolean',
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
        $prefix = "BO-{$year}-";

        $last = static::withTrashed()->where('order_number', 'like', $prefix.'%')
            ->orderByRaw('LENGTH(order_number) DESC, order_number DESC')
            ->value('order_number');

        $num = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad($num, 4, '0', STR_PAD_LEFT);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN => 'In Bearbeitung',
            self::STATUS_OFFERED => 'Angeboten',
            self::STATUS_PARTIALLY_CONFIRMED => 'Teilbestätigt',
            self::STATUS_CONFIRMED => 'Bestätigt',
            self::STATUS_REJECTED => 'Abgelehnt',
            self::STATUS_CANCELLED => 'Storniert',
            default => $this->status,
        };
    }

    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_OPEN => 'In Bearbeitung',
            self::STATUS_OFFERED => 'Angeboten',
            self::STATUS_PARTIALLY_CONFIRMED => 'Teilbestätigt',
            self::STATUS_CONFIRMED => 'Bestätigt',
            self::STATUS_REJECTED => 'Abgelehnt',
            self::STATUS_CANCELLED => 'Storniert',
        ];
    }
}
