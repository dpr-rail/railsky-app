<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Infrastructure Speed Restriction Model
 *
 * Represents temporary speed restrictions and notices (Langsamfahrstellen - La).
 * Can be linked to an element or defined by km range.
 */
class InfSpeedRestriction extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_speed_restrictions';

    protected $fillable = [
        'line_id',
        'element_id',
        'code',
        'direction',
        'km_from',
        'km_to',
        'speed_kmh',
        'restriction_type',
        'is_signaled',
        'description',
        'reason',
        'icon_code',
        'status',
        'valid_from',
        'valid_to',
        'created_by_id',
        'approved_by_id',
        'approved_at',
        'lifted_by_id',
        'lifted_at',
        'lift_reason',
    ];

    protected $casts = [
        'km_from' => 'decimal:3',
        'km_to' => 'decimal:3',
        'speed_kmh' => 'integer',
        'is_signaled' => 'boolean',
        'valid_from' => 'datetime',
        'valid_to' => 'datetime',
        'approved_at' => 'datetime',
        'lifted_at' => 'datetime',
    ];

    /**
     * Direction constants
     */
    const DIRECTION_ASCENDING = 'ascending';

    const DIRECTION_DESCENDING = 'descending';

    const DIRECTION_BOTH = 'both';

    const DIRECTION_OPERATIONAL_POINT = 'operational_point';

    const DIRECTIONS = [
        self::DIRECTION_ASCENDING => 'Ascending',
        self::DIRECTION_DESCENDING => 'Descending',
        self::DIRECTION_BOTH => 'Both',
        self::DIRECTION_OPERATIONAL_POINT => 'Operational Point',
    ];

    /**
     * Restriction type constants
     */
    const TYPE_SPEED = 'speed';

    const TYPE_INFORMATION = 'information';

    const TYPE_WARNING = 'warning';

    const RESTRICTION_TYPES = [
        self::TYPE_SPEED => 'Speed Restriction',
        self::TYPE_INFORMATION => 'Information',
        self::TYPE_WARNING => 'Warning',
    ];

    /**
     * Status constants
     */
    const STATUS_DRAFT = 'draft';

    const STATUS_PENDING = 'pending_approval';

    const STATUS_APPROVED = 'approved';

    const STATUS_ACTIVE = 'active';

    const STATUS_LIFTED = 'lifted';

    const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_PENDING => 'Pending Approval',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_LIFTED => 'Lifted',
    ];

    // ========================================
    // Relationships
    // ========================================

    /**
     * Get the line this restriction belongs to.
     */
    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    /**
     * Get the element this restriction is linked to (optional).
     */
    public function element(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'element_id');
    }

    /**
     * Get the icon for this restriction.
     */
    public function icon(): BelongsTo
    {
        return $this->belongsTo(InfRestrictionIcon::class, 'icon_code', 'code');
    }

    /**
     * Get the user who created this restriction.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * Get the user who approved this restriction.
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    /**
     * Get the user who lifted this restriction.
     */
    public function liftedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lifted_by_id');
    }

    // ========================================
    // Scopes
    // ========================================

    /**
     * Scope to active restrictions.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope to restrictions on a specific line.
     */
    public function scopeOnLine($query, $lineId)
    {
        return $query->where('line_id', $lineId);
    }

    /**
     * Scope to restrictions for a specific direction.
     */
    public function scopeForDirection($query, string $direction)
    {
        return $query->where(function ($q) use ($direction) {
            $q->where('direction', $direction)
                ->orWhere('direction', self::DIRECTION_BOTH);
        });
    }

    /**
     * Scope to restrictions within a km range.
     */
    public function scopeInKmRange($query, $kmFrom, $kmTo)
    {
        return $query->where('km_from', '<=', $kmTo)
            ->where('km_to', '>=', $kmFrom);
    }

    /**
     * Scope to currently valid restrictions (by date).
     */
    public function scopeCurrentlyValid($query)
    {
        $today = now()->toDateString();

        return $query->where(function ($q) use ($today) {
            $q->whereNull('valid_from')
                ->orWhere('valid_from', '<=', $today);
        })->where(function ($q) use ($today) {
            $q->whereNull('valid_to')
                ->orWhere('valid_to', '>=', $today);
        });
    }

    /**
     * Scope to speed restrictions only.
     */
    public function scopeSpeedRestrictions($query)
    {
        return $query->where('restriction_type', self::TYPE_SPEED);
    }

    /**
     * Scope to pending approval.
     */
    public function scopePendingApproval($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    // ========================================
    // Accessors & Mutators
    // ========================================

    /**
     * Get the km range as formatted string.
     */
    public function getKmRangeAttribute(): string
    {
        return sprintf('km %.3f - %.3f', $this->km_from, $this->km_to);
    }

    /**
     * Get the direction label.
     */
    public function getDirectionLabelAttribute(): string
    {
        return self::DIRECTIONS[$this->direction] ?? $this->direction;
    }

    /**
     * Get the restriction type label.
     */
    public function getTypeLabelAttribute(): string
    {
        return self::RESTRICTION_TYPES[$this->restriction_type] ?? $this->restriction_type;
    }

    /**
     * Get the status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Get the speed display string.
     */
    public function getSpeedDisplayAttribute(): string
    {
        return $this->speed_kmh ? "{$this->speed_kmh} km/h" : '-';
    }

    /**
     * Check if this restriction is currently active.
     */
    public function getIsActiveAttribute(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        $today = now()->toDateString();

        if ($this->valid_from && $this->valid_from > $today) {
            return false;
        }

        if ($this->valid_to && $this->valid_to < $today) {
            return false;
        }

        return true;
    }

    /**
     * Check if this restriction can be approved.
     */
    public function getCanApproveAttribute(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PENDING]);
    }

    /**
     * Check if this restriction can be lifted.
     */
    public function getCanLiftAttribute(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_ACTIVE]);
    }

    // ========================================
    // Methods
    // ========================================

    /**
     * Submit for approval.
     */
    public function submitForApproval(): void
    {
        if ($this->status !== self::STATUS_DRAFT) {
            throw new \InvalidArgumentException('Only draft restrictions can be submitted for approval.');
        }

        $this->status = self::STATUS_PENDING;
        $this->save();
    }

    /**
     * Approve the restriction.
     */
    public function approve(User $approver): void
    {
        if (! $this->can_approve) {
            throw new \InvalidArgumentException('This restriction cannot be approved.');
        }

        $this->status = self::STATUS_APPROVED;
        $this->approved_by_id = $approver->id;
        $this->approved_at = now();
        $this->save();
    }

    /**
     * Activate the restriction.
     */
    public function activate(): void
    {
        if ($this->status !== self::STATUS_APPROVED) {
            throw new \InvalidArgumentException('Only approved restrictions can be activated.');
        }

        $this->status = self::STATUS_ACTIVE;
        $this->save();
    }

    /**
     * Lift the restriction.
     */
    public function lift(User $liftedBy, ?string $reason = null): void
    {
        if (! $this->can_lift) {
            throw new \InvalidArgumentException('This restriction cannot be lifted.');
        }

        $this->status = self::STATUS_LIFTED;
        $this->lifted_by_id = $liftedBy->id;
        $this->lifted_at = now();
        $this->lift_reason = $reason;
        $this->save();
    }
}
