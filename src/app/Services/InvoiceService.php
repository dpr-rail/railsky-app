<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\SystemSetting;
use App\Models\Tenant;
use App\Models\SubscriptionItem;
use App\Models\BillableItem;
use App\Models\CombinationDiscount;
use Illuminate\Support\Facades\DB;
use Exception;

class InvoiceService
{
    /**
     * Create an invoice for a subscription item
     */
    public function createInvoiceForSubscription(
        Tenant $tenant,
        SubscriptionItem $subscriptionItem,
        BillableItem $billableItem,
        ?CombinationDiscount $appliedDiscount = null
    ): Invoice {
        DB::beginTransaction();

        try {
            // Get tax settings
            $isSmallBusiness = SystemSetting::get('is_small_business', true);
            $taxRate = $isSmallBusiness ? 0 : SystemSetting::get('tax_rate', 0);
            $taxName = SystemSetting::get('tax_name', 'MwSt.');

            // Calculate amounts
            $unitPrice = $subscriptionItem->unit_price;
            $quantity = $subscriptionItem->quantity;
            $subtotal = $unitPrice * $quantity;

            // Apply combination discount if applicable
            $discountAmount = 0;
            if ($appliedDiscount) {
                $discountAmount = $appliedDiscount->calculateDiscount($subtotal);
                $subtotal -= $discountAmount;
            }

            $taxAmount = $isSmallBusiness ? 0 : round($subtotal * ($taxRate / 100), 2);
            $total = $subtotal + $taxAmount;

            // Get invoice settings
            $dueDays = SystemSetting::get('invoice_due_days', 14);

            // Prepare line items
            $billingPeriodText = $subscriptionItem->billing_period === 'monthly' ? 'Monthly' : 'Yearly';
            $lineItems = [
                [
                    'description' => $billableItem->name . " ({$billingPeriodText})",
                    'item_type' => $billableItem->item_type,
                    'item_code' => $billableItem->code,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $unitPrice * $quantity,
                    'billing_period' => $subscriptionItem->billing_period,
                    'period_start' => $subscriptionItem->subscription_start->format('Y-m-d'),
                    'period_end' => $subscriptionItem->subscription_end->format('Y-m-d'),
                    'is_trial' => $subscriptionItem->is_trial,
                ]
            ];

            // Add discount line item if applicable
            if ($appliedDiscount) {
                $lineItems[] = [
                    'description' => "Bundle-Rabatt: {$appliedDiscount->name}" .
                                   ($appliedDiscount->discount_type === 'percentage'
                                       ? " (-{$appliedDiscount->discount_value}%)"
                                       : " (-€" . number_format($appliedDiscount->discount_value, 2) . ")"),
                    'item_type' => 'discount',
                    'item_code' => 'DISCOUNT_' . $appliedDiscount->id,
                    'quantity' => 1,
                    'unit_price' => -$discountAmount,
                    'subtotal' => -$discountAmount,
                    'discount_id' => $appliedDiscount->id,
                    'discount_type' => $appliedDiscount->discount_type,
                    'discount_value' => $appliedDiscount->discount_value,
                ]
;
            }

            // If trial, the total should be 0
            if ($subscriptionItem->is_trial) {
                $subtotal = 0;
                $taxAmount = 0;
                $total = 0;
            }

            // Get billing address from tenant
            $billingAddress = [
                'name' => $tenant->name,
                'contact_name' => $tenant->contact_name,
                'address' => $tenant->address,
                'postal_code' => $tenant->postal_code,
                'city' => $tenant->city,
                'country' => $tenant->country,
                'email' => $tenant->contact_email,
                'phone' => $tenant->contact_phone,
            ];

            // Create invoice
            $invoice = Invoice::create([
                'tenant_id' => $tenant->id,
                'subscription_id' => null, // Not using Cashier subscription for marketplace items
                'invoice_number' => Invoice::generateInvoiceNumber(),
                'status' => $subscriptionItem->is_trial ? Invoice::STATUS_PAID : Invoice::STATUS_DRAFT,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
                'currency' => 'EUR',
                'invoice_date' => now(),
                'due_date' => now()->addDays($dueDays),
                'paid_at' => $subscriptionItem->is_trial ? now() : null,
                'payment_method' => $subscriptionItem->is_trial ? 'trial' : null,
                'billing_address' => $billingAddress,
                'line_items' => $lineItems,
                'notes' => $this->generateInvoiceNotes($isSmallBusiness, $subscriptionItem),
            ]);

            DB::commit();

            return $invoice;

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Create an invoice for increasing quantity of an operating unit
     */
    public function createInvoiceForQuantityIncrease(
        Tenant $tenant,
        SubscriptionItem $subscriptionItem,
        BillableItem $billableItem,
        int $additionalQuantity
    ): Invoice {
        DB::beginTransaction();

        try {
            // Get tax settings
            $isSmallBusiness = SystemSetting::get('is_small_business', true);
            $taxRate = $isSmallBusiness ? 0 : SystemSetting::get('tax_rate', 0);
            $taxName = SystemSetting::get('tax_name', 'MwSt.');

            // Calculate prorated amounts
            $unitPrice = $subscriptionItem->unit_price;
            $remainingDays = now()->diffInDays($subscriptionItem->subscription_end);
            $totalDays = $subscriptionItem->subscription_start->diffInDays($subscriptionItem->subscription_end);

            // Calculate prorated price for the remaining period
            $proratedUnitPrice = round(($unitPrice / $totalDays) * $remainingDays, 2);
            $subtotal = $proratedUnitPrice * $additionalQuantity;
            $taxAmount = $isSmallBusiness ? 0 : round($subtotal * ($taxRate / 100), 2);
            $total = $subtotal + $taxAmount;

            // Get invoice settings
            $dueDays = SystemSetting::get('invoice_due_days', 14);

            // Prepare line items
            $lineItems = [
                [
                    'description' => $billableItem->name . ' (Additional Quantity - Prorated)',
                    'item_type' => $billableItem->item_type,
                    'item_code' => $billableItem->code,
                    'quantity' => $additionalQuantity,
                    'unit_price' => $proratedUnitPrice,
                    'subtotal' => $subtotal,
                    'period_start' => now()->format('Y-m-d'),
                    'period_end' => $subscriptionItem->subscription_end->format('Y-m-d'),
                    'is_prorated' => true,
                    'original_unit_price' => $unitPrice,
                ]
            ];

            // Get billing address from tenant
            $billingAddress = [
                'name' => $tenant->name,
                'contact_name' => $tenant->contact_name,
                'address' => $tenant->address,
                'postal_code' => $tenant->postal_code,
                'city' => $tenant->city,
                'country' => $tenant->country,
                'email' => $tenant->contact_email,
                'phone' => $tenant->contact_phone,
            ];

            // Create invoice
            $invoice = Invoice::create([
                'tenant_id' => $tenant->id,
                'subscription_id' => null,
                'invoice_number' => Invoice::generateInvoiceNumber(),
                'status' => Invoice::STATUS_DRAFT,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
                'currency' => 'EUR',
                'invoice_date' => now(),
                'due_date' => now()->addDays($dueDays),
                'billing_address' => $billingAddress,
                'line_items' => $lineItems,
                'notes' => $this->generateInvoiceNotes($isSmallBusiness, $subscriptionItem),
            ]);

            DB::commit();

            return $invoice;

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Create a single invoice for multiple subscription items (one order)
     */
    public function createInvoiceForMultipleSubscriptions(
        Tenant $tenant,
        array $subscriptions, // Array of ['subscription' => SubscriptionItem, 'item' => BillableItem]
        ?CombinationDiscount $appliedDiscount = null
    ): Invoice {
        DB::beginTransaction();

        try {
            // Get tax settings
            $isSmallBusiness = SystemSetting::get('is_small_business', true);
            $taxRate = $isSmallBusiness ? 0 : SystemSetting::get('tax_rate', 0);

            // Prepare line items and calculate totals
            $lineItems = [];
            $subtotal = 0;
            $isTrial = false;

            foreach ($subscriptions as $sub) {
                $subscriptionItem = $sub['subscription'];
                $billableItem = $sub['item'];

                $unitPrice = $subscriptionItem->unit_price;
                $quantity = $subscriptionItem->quantity;
                $itemSubtotal = $unitPrice * $quantity;
                $subtotal += $itemSubtotal;

                // Check if ANY item is a trial
                if ($subscriptionItem->is_trial) {
                    $isTrial = true;
                }

                $billingPeriodText = $subscriptionItem->billing_period === 'monthly' ? 'Monthly' : 'Yearly';
                $lineItems[] = [
                    'description' => $billableItem->name . " ({$billingPeriodText})" .
                                   ($subscriptionItem->is_trial ? ' - Trial' : ''),
                    'item_type' => $billableItem->item_type,
                    'item_code' => $billableItem->code,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $itemSubtotal,
                    'billing_period' => $subscriptionItem->billing_period,
                    'period_start' => $subscriptionItem->subscription_start->format('Y-m-d'),
                    'period_end' => $subscriptionItem->subscription_end->format('Y-m-d'),
                    'is_trial' => $subscriptionItem->is_trial,
                ];
            }

            // Apply combination discount if applicable
            $discountAmount = 0;
            if ($appliedDiscount) {
                $discountAmount = $appliedDiscount->calculateDiscount($subtotal);
                $subtotal -= $discountAmount;

                $lineItems[] = [
                    'description' => "Bundle-Rabatt: {$appliedDiscount->name}" .
                                   ($appliedDiscount->discount_type === 'percentage'
                                       ? " (-{$appliedDiscount->discount_value}%)"
                                       : " (-€" . number_format($appliedDiscount->discount_value, 2) . ")"),
                    'item_type' => 'discount',
                    'item_code' => 'DISCOUNT_' . $appliedDiscount->id,
                    'quantity' => 1,
                    'unit_price' => -$discountAmount,
                    'subtotal' => -$discountAmount,
                    'discount_id' => $appliedDiscount->id,
                    'discount_type' => $appliedDiscount->discount_type,
                    'discount_value' => $appliedDiscount->discount_value,
                ];
            }

            // If trial, the total should be 0
            if ($isTrial) {
                $subtotal = 0;
                $taxAmount = 0;
                $total = 0;
            } else {
                $taxAmount = $isSmallBusiness ? 0 : round($subtotal * ($taxRate / 100), 2);
                $total = $subtotal + $taxAmount;
            }

            // Get invoice settings
            $dueDays = SystemSetting::get('invoice_due_days', 14);

            // Get billing address from tenant
            $billingAddress = [
                'name' => $tenant->name,
                'contact_name' => $tenant->contact_name,
                'address' => $tenant->address,
                'postal_code' => $tenant->postal_code,
                'city' => $tenant->city,
                'country' => $tenant->country,
                'email' => $tenant->contact_email,
                'phone' => $tenant->contact_phone,
            ];

            // Create invoice
            $invoice = Invoice::create([
                'tenant_id' => $tenant->id,
                'subscription_id' => null,
                'invoice_number' => Invoice::generateInvoiceNumber(),
                'status' => $isTrial ? Invoice::STATUS_PAID : Invoice::STATUS_DRAFT,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
                'currency' => 'EUR',
                'invoice_date' => now(),
                'due_date' => now()->addDays($dueDays),
                'paid_at' => $isTrial ? now() : null,
                'payment_method' => $isTrial ? 'trial' : null,
                'billing_address' => $billingAddress,
                'line_items' => $lineItems,
                'notes' => $this->generateMultiItemInvoiceNotes($isSmallBusiness, $isTrial, $subscriptions[0]['subscription'] ?? null),
            ]);

            DB::commit();

            return $invoice;

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Generate invoice notes for multi-item orders
     */
    private function generateMultiItemInvoiceNotes(bool $isSmallBusiness, bool $isTrial, ?SubscriptionItem $firstSubscription): string
    {
        $notes = '';

        if ($isTrial && $firstSubscription) {
            $notes = "Trial Period - No payment required.\n";
            $notes .= "Trial ends on: " . $firstSubscription->subscription_end->format('d.m.Y') . "\n\n";
        }

        if ($isSmallBusiness) {
            $notes .= "Gemäß §19 UStG wird keine Umsatzsteuer ausgewiesen (Kleinunternehmerregelung).\n";
            $notes .= "According to §19 UStG, no VAT is shown (small business regulation).";
        }

        return $notes;
    }

    /**
     * Generate invoice notes based on settings and subscription details
     */
    private function generateInvoiceNotes(bool $isSmallBusiness, SubscriptionItem $subscriptionItem): string
    {
        $notes = '';

        if ($subscriptionItem->is_trial) {
            $notes .= "This is a trial subscription. No payment is required.\n\n";
        }

        if ($isSmallBusiness) {
            $notes .= "Gemäß §19 UStG wird keine Umsatzsteuer ausgewiesen (Kleinunternehmerregelung).\n";
            $notes .= "According to §19 UStG, no VAT is shown (small business regulation).";
        }

        return $notes;
    }

    /**
     * Mark an invoice as paid
     */
    public function markInvoiceAsPaid(Invoice $invoice, string $paymentMethod, ?string $transactionId = null): Invoice
    {
        $invoice->markAsPaid($paymentMethod);

        if ($transactionId) {
            $invoice->update(['notes' => ($invoice->notes ?? '') . "\n\nTransaction ID: {$transactionId}"]);
        }

        return $invoice->fresh();
    }

    /**
     * Get all unpaid invoices for a tenant
     */
    public function getUnpaidInvoicesForTenant(Tenant $tenant)
    {
        return Invoice::where('tenant_id', $tenant->id)
            ->whereIn('status', [Invoice::STATUS_DRAFT, Invoice::STATUS_SENT, Invoice::STATUS_OVERDUE])
            ->orderBy('invoice_date', 'desc')
            ->get();
    }

    /**
     * Check and mark overdue invoices
     */
    public function checkAndMarkOverdueInvoices(): int
    {
        $overdueInvoices = Invoice::where('status', '!=', Invoice::STATUS_PAID)
            ->where('status', '!=', Invoice::STATUS_CANCELLED)
            ->where('due_date', '<', now())
            ->get();

        foreach ($overdueInvoices as $invoice) {
            $invoice->markAsOverdue();
        }

        return $overdueInvoices->count();
    }
}
