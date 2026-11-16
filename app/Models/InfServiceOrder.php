<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Order for a service facility (stabling, power, water, disposal, ...).
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfServiceOrder extends Model
{
    use SoftDeletes;

    protected $table = 'inf_service_orders';

    public const STATUS_OPEN = 'open';

    public const STATUS_OFFERED = 'offered';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [self::STATUS_OPEN, self::STATUS_OFFERED, self::STATUS_CONFIRMED, self::STATUS_REJECTED, self::STATUS_CANCELLED];

    protected $fillable = [
        'order_number', 'element_id', 'railway_operator_id', 'train_path_order_id', 'status',
        'from_dt', 'to_dt', 'quantity', 'axles', 'wagons', 'vehicles', 'length_m', 'vehicle_ref',
        'voucher_code', 'comment', 'notes', 'requested_at', 'confirmed_at', 'has_conflict', 'conflict_note',
        'reservail_order_id', 'reservail_source', 'created_by_id',
    ];

    protected $casts = [
        'from_dt' => 'datetime',
        'to_dt' => 'datetime',
        'requested_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'quantity' => 'decimal:3',
        'length_m' => 'decimal:2',
        'has_conflict' => 'boolean',
        'reservail_source' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (InfServiceOrder $order) {
            if (! $order->order_number) {
                $order->order_number = static::generateOrderNumber();
            }
        });
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'element_id');
    }

    public function railwayOperator(): BelongsTo
    {
        return $this->belongsTo(InfRailwayOperator::class, 'railway_operator_id');
    }

    public function trainPathOrder(): BelongsTo
    {
        return $this->belongsTo(InfTrainPathOrder::class, 'train_path_order_id');
    }

    public function charges(): MorphMany
    {
        return $this->morphMany(InfOrderCharge::class, 'order', 'order_type', 'order_id')->orderBy('position');
    }

    public function currentCharges(): MorphMany
    {
        return $this->charges()->where('is_current', true);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_OPEN, self::STATUS_OFFERED, self::STATUS_CONFIRMED], true);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_OFFERED, self::STATUS_CONFIRMED]);
    }

    public function getStatusLabelAttribute(): string
    {
        return __('railsky.infrastructure.options.service_order_status.'.$this->status);
    }

    private static function generateOrderNumber(): string
    {
        $prefix = 'SO-'.now()->format('Y').'-';

        $last = static::withTrashed()->where('order_number', 'like', $prefix.'%')
            ->orderByRaw('LENGTH(order_number) DESC, order_number DESC')
            ->value('order_number');

        $num = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $num, 4, '0', STR_PAD_LEFT);
    }
}
