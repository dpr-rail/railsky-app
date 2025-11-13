<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class Invoice extends Model
{
    use CentralConnection, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'subscription_id',
        'invoice_number',
        'status',
        'subtotal',
        'tax_amount',
        'total_amount',
        'currency',
        'invoice_date',
        'due_date',
        'paid_at',
        'payment_method',
        'notes',
        'billing_address',
        'line_items',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'invoice_date' => 'date',
        'due_date' => 'date',
        'paid_at' => 'date',
        'billing_address' => 'array',
        'line_items' => 'array',
    ];

    // Status constants
    const STATUS_DRAFT = 'draft';

    const STATUS_SENT = 'sent';

    const STATUS_PAID = 'paid';

    const STATUS_OVERDUE = 'overdue';

    const STATUS_CANCELLED = 'cancelled';

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_OVERDUE ||
               ($this->status !== self::STATUS_PAID && $this->due_date < now());
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function markAsPaid(?string $paymentMethod = null): void
    {
        $this->update([
            'status' => self::STATUS_PAID,
            'paid_at' => now(),
            'payment_method' => $paymentMethod,
        ]);
    }

    public function markAsOverdue(): void
    {
        if (! $this->isPaid() && $this->due_date < now()) {
            $this->update(['status' => self::STATUS_OVERDUE]);
        }
    }

    public static function generateInvoiceNumber(): string
    {
        $year = now()->year;
        $lastInvoice = self::whereYear('invoice_date', $year)
            ->orderBy('invoice_number', 'desc')
            ->first();

        if ($lastInvoice) {
            preg_match('/INV-(\d{4})-(\d{4})/', $lastInvoice->invoice_number, $matches);
            $number = isset($matches[2]) ? intval($matches[2]) + 1 : 1;
        } else {
            $number = 1;
        }

        return sprintf('INV-%d-%04d', $year, $number);
    }
}
