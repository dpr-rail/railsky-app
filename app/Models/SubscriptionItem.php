<?php

namespace App\Models;

use App\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class SubscriptionItem extends Model
{
    use Auditable, CentralConnection, HasFactory;

    protected $fillable = [
        'tenant_id',
        'item_type', // 'module', 'operating_unit', 'feature'
        'item_code', // Link to billable_items.code
        'item_name', // 'infrastructure', 'personnel', 'api_access', etc.
        'quantity',
        'unit_price',
        'billing_period', // 'monthly' or 'yearly'
        'total_price',
        'subscription_start',
        'subscription_end',
        'is_trial',
        'status',
        'stripe_subscription_id',
        'stripe_price_id',
        'cancellation_requested_at',
        'cancellation_date',
        'cancellation_reason',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'subscription_start' => 'datetime',
        'subscription_end' => 'datetime',
        'cancellation_requested_at' => 'datetime',
        'cancellation_date' => 'date',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
        'is_trial' => 'boolean',
    ];

    // Item types
    const TYPE_MODULE = 'module';

    const TYPE_OPERATING_UNIT = 'operating_unit';

    const TYPE_FEATURE = 'feature';

    // Status constants
    const STATUS_ACTIVE = 'active';

    const STATUS_INACTIVE = 'inactive';

    const STATUS_CANCELLED = 'cancelled';

    const STATUS_EXPIRED = 'expired';

    const STATUS_READ_ONLY = 'read_only'; // In grace period after expiration (30 days)

    const STATUS_DEACTIVATED = 'deactivated'; // After grace period, needs super-admin (90 days total)

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function billableItem()
    {
        return $this->belongsTo(BillableItem::class, 'item_code', 'code');
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where('subscription_end', '>', now());
    }

    public function scopeExpiringSoon($query, int $days = 30)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->whereBetween('subscription_end', [now(), now()->addDays($days)]);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->subscription_end->isFuture();
    }

    public function isExpired(): bool
    {
        return $this->subscription_end->isPast();
    }

    public function isInGracePeriod(): bool
    {
        if (! $this->isExpired()) {
            return false;
        }

        $gracePeriodEnd = $this->subscription_end->addDays(30);

        return $gracePeriodEnd->isFuture();
    }

    /**
     * Request cancellation - prevents automatic renewal at subscription_end
     */
    public function requestCancellation(?string $reason = null): void
    {
        if ($this->cancellation_requested_at) {
            throw new \Exception('Cancellation already requested');
        }

        $this->cancellation_requested_at = now();
        // Cancellation date is the subscription_end date (no automatic renewal)
        $this->cancellation_date = $this->subscription_end->toDateString();
        $this->cancellation_reason = $reason;
        $this->save();
    }

    /**
     * Check if cancellation has been requested
     */
    public function isCancellationPending(): bool
    {
        return $this->cancellation_requested_at !== null && $this->cancellation_date !== null;
    }

    /**
     * Get days until cancellation
     */
    public function daysUntilCancellation(): ?int
    {
        if (! $this->cancellation_date) {
            return null;
        }

        return now()->diffInDays($this->cancellation_date, false);
    }

    /**
     * Cancel cancellation request (revert)
     */
    public function cancelCancellation(): void
    {
        if (! $this->cancellation_requested_at) {
            throw new \Exception('No cancellation request to cancel');
        }

        $this->update([
            'cancellation_requested_at' => null,
            'cancellation_date' => null,
            'cancellation_reason' => null,
        ]);

        // Refresh the model to ensure we have the latest data
        $this->refresh();
    }

    /**
     * Actually cancel the subscription (called by scheduled task after cancellation date passes)
     */
    public function executeCancel(): void
    {
        $this->status = self::STATUS_CANCELLED;
        $this->save();
    }

    /**
     * Check if subscription is in read-only period (30 days after expiration)
     */
    public function isInReadOnlyPeriod(): bool
    {
        if (! $this->subscription_end->isPast()) {
            return false;
        }

        $readOnlyEnd = $this->subscription_end->copy()->addDays(30);

        return now()->lessThan($readOnlyEnd);
    }

    /**
     * Check if cancellation can be reverted (still within paid subscription period)
     */
    public function canRevertCancellation(): bool
    {
        return $this->status === self::STATUS_ACTIVE &&
               $this->isCancellationPending() &&
               $this->subscription_end->isFuture();
    }

    /**
     * Check if subscription can be reactivated by tenant admin (within 30 days after expiration)
     * This is a NEW PURCHASE after expiration, not just reverting cancellation
     */
    public function canBeReactivatedByTenant(): bool
    {
        return $this->isInReadOnlyPeriod() &&
               in_array($this->status, [self::STATUS_EXPIRED, self::STATUS_CANCELLED, self::STATUS_READ_ONLY]);
    }

    /**
     * Check if subscription can be reactivated by super admin (30-120 days after expiration)
     */
    public function canBeReactivatedBySuperAdmin(): bool
    {
        if (! $this->subscription_end->isPast()) {
            return false;
        }

        $daysSinceExpiration = $this->subscription_end->diffInDays(now());

        return $daysSinceExpiration > 30 &&
               $daysSinceExpiration <= 120 &&
               $this->status === self::STATUS_DEACTIVATED;
    }

    /**
     * Get days remaining in read-only period
     */
    public function daysRemainingInReadOnlyPeriod(): ?int
    {
        if (! $this->isInReadOnlyPeriod()) {
            return null;
        }

        $readOnlyEnd = $this->subscription_end->copy()->addDays(30);

        return now()->diffInDays($readOnlyEnd, false);
    }

    /**
     * Move subscription to read-only status
     */
    public function moveToReadOnly(): void
    {
        $this->status = self::STATUS_READ_ONLY;
        $this->save();
    }

    /**
     * Deactivate subscription (after read-only period)
     */
    public function deactivate(): void
    {
        $this->status = self::STATUS_DEACTIVATED;
        $this->save();
    }

    /**
     * Reactivate subscription by purchasing again
     */
    public function reactivate(string $billingPeriod = 'yearly', bool $isTrial = false): void
    {
        $subscriptionEnd = $isTrial ? now()->addDays(30) : ($billingPeriod === 'monthly' ? now()->addMonth() : now()->addYear());

        // Update all fields including clearing cancellation data
        $this->update([
            'status' => self::STATUS_ACTIVE,
            'subscription_start' => now(),
            'subscription_end' => $subscriptionEnd,
            'is_trial' => $isTrial,
            'billing_period' => $billingPeriod,
            'cancellation_requested_at' => null,
            'cancellation_date' => null,
            'cancellation_reason' => null,
        ]);

        // Refresh the model to ensure we have the latest data
        $this->refresh();
    }
}
