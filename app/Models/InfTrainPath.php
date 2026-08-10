<?php

namespace App\Models;

use App\Jobs\AssignZuglaufmeldungen;
use App\Jobs\CalculateKeyRotation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Train paths (Trassen) for timetable management.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTrainPath extends Model
{
    use SoftDeletes;

    protected $table = 'inf_train_paths';

    const TYPE_PASSENGER = 'passenger';

    const TYPE_FREIGHT = 'freight';

    const TYPE_MIXED = 'mixed';

    const TYPE_WORK = 'work';

    const TYPE_EMPTY = 'empty';

    const STATUS_DRAFT = 'draft';

    const STATUS_REQUESTED = 'requested';

    const STATUS_CONFIRMED = 'confirmed';

    const STATUS_REJECTED = 'rejected';

    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'line_id',
        'railway_operator_id',
        'order_id',
        'umlauf_id',
        'train_number',
        'train_type',
        'vehicle_type',
        'vehicle_type_id',
        'train_length_m',
        'train_weight_t',
        'max_speed_kmh',
        'notes',
        'status',
        'confirmed_at',
        'confirmed_by_id',
        'rejected_reason',
        'price_per_km',
        'total_km',
        'total_price',
        'created_by_id',
        'is_processed',
        'travel_time_warning',
        'travel_time_warning_notes',
    ];

    protected $casts = [
        'train_length_m' => 'decimal:1',
        'train_weight_t' => 'decimal:1',
        'max_speed_kmh' => 'integer',
        'confirmed_at' => 'datetime',
        'price_per_km' => 'decimal:4',
        'total_km' => 'decimal:3',
        'total_price' => 'decimal:2',
        'is_processed' => 'boolean',
    ];

    // ========================================
    // Boot
    // ========================================

    protected static function booted(): void
    {
        static::saved(function (InfTrainPath $path) {
            // Dispatch jobs to recalculate ZLM and key rotation for all operating days
            AssignZuglaufmeldungen::dispatch($path);
            CalculateKeyRotation::dispatch($path);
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

    /**
     * Vehicle used for physics-based travel time calculation (InfFahrzeitberechnungService).
     * Required when the line's travel_time_calculation_method is 'physics_calculation'.
     */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(InfVehicleType::class, 'vehicle_type_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(InfTrainPathOrder::class, 'order_id');
    }

    public function umlauf(): BelongsTo
    {
        return $this->belongsTo(InfTrainPathUmlauf::class, 'umlauf_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(InfTrainPathStop::class, 'train_path_id')->orderBy('sort_order');
    }

    public function operatingDays(): HasMany
    {
        return $this->hasMany(InfTrainPathOperatingDay::class, 'train_path_id')->orderBy('operating_date');
    }

    public function dayVariations(): HasMany
    {
        return $this->hasMany(InfTrainPathDayVariation::class, 'train_path_id')->orderBy('operating_date');
    }

    public function stopKeys(): HasManyThrough
    {
        return $this->hasManyThrough(InfTrainPathStopKey::class, InfTrainPathStop::class, 'train_path_id', 'train_path_stop_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeForLine($query, int $lineId)
    {
        return $query->where('line_id', $lineId);
    }

    public function scopeOnDate($query, string $date)
    {
        return $query->whereHas('operatingDays', fn ($q) => $q->where('operating_date', $date));
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    // ========================================
    // Helpers
    // ========================================

    /**
     * Determine the direction of this train path (ascending = km increasing).
     */
    public function getDirection(): string
    {
        $stops = $this->stops()->with('element')->get();

        if ($stops->count() < 2) {
            return InfTimetableLocationMessage::DIRECTION_ASCENDING;
        }

        $firstKm = $stops->first()?->km_position ?? 0;
        $lastKm = $stops->last()?->km_position ?? 0;

        return $firstKm <= $lastKm
            ? InfTimetableLocationMessage::DIRECTION_ASCENDING
            : InfTimetableLocationMessage::DIRECTION_DESCENDING;
    }

    /**
     * Calculate and store total_km from stops.
     */
    public function recalculateTotalKm(): void
    {
        $stops = $this->stops()->whereNotNull('km_position')->get();

        if ($stops->count() < 2) {
            return;
        }

        $kms = $stops->pluck('km_position')->map(fn ($v) => (float) $v);
        $totalKm = abs($kms->max() - $kms->min());

        $pricePerKm = $this->price_per_km;
        $this->updateQuietly([
            'total_km' => $totalKm,
            'total_price' => $pricePerKm ? $totalKm * (float) $pricePerKm : null,
        ]);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => __('railsky.timetable.path_status.draft'),
            self::STATUS_REQUESTED => __('railsky.timetable.path_status.requested'),
            self::STATUS_CONFIRMED => __('railsky.timetable.path_status.confirmed'),
            self::STATUS_REJECTED => __('railsky.timetable.path_status.rejected'),
            self::STATUS_CANCELLED => __('railsky.timetable.path_status.cancelled'),
            default => $this->status,
        };
    }

    public static function getTrainTypeOptions(): array
    {
        return [
            self::TYPE_PASSENGER => __('railsky.timetable.train_type.passenger'),
            self::TYPE_FREIGHT => __('railsky.timetable.train_type.freight'),
            self::TYPE_MIXED => __('railsky.timetable.train_type.mixed'),
            self::TYPE_WORK => __('railsky.timetable.train_type.work'),
            self::TYPE_EMPTY => __('railsky.timetable.train_type.empty'),
        ];
    }
}
