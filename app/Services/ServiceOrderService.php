<?php

namespace App\Services;

use App\Models\InfServiceOrder;
use App\Services\Pricing\TariffService;

/**
 * Business rules for service orders: capacity/occupancy conflicts, price calculation and status changes.
 */
class ServiceOrderService
{
    public function __construct(private readonly TariffService $tariffs) {}

    /**
     * Flags overlapping orders above the capacity of the facility and notes the live occupancy.
     * Sets has_conflict / conflict_note without touching timestamps or triggering observers.
     */
    public function checkConflicts(InfServiceOrder $order): bool
    {
        $element = $order->element;
        $capacity = $element->serviceCapacity();

        $overlapping = InfServiceOrder::query()
            ->where('element_id', $order->element_id)
            ->whereIn('status', [InfServiceOrder::STATUS_OFFERED, InfServiceOrder::STATUS_CONFIRMED])
            ->where('id', '!=', $order->id ?? 0)
            ->where('from_dt', '<', $order->to_dt)
            ->where('to_dt', '>', $order->from_dt)
            ->get();

        $used = $overlapping->sum(fn (InfServiceOrder $o) => max(1, (int) $o->vehicles));
        $needed = max(1, (int) $order->vehicles);

        $notes = [];
        if ($used + $needed > $capacity) {
            $notes[] = __('railsky.infrastructure.service_order.conflict_capacity', [
                'used' => $used, 'needed' => $needed, 'capacity' => $capacity,
            ]);
        }

        if ($element->current_occupancy_state === 'occupied'
            && $order->from_dt <= now()->addHours(2) && $order->to_dt >= now()) {
            $notes[] = __('railsky.infrastructure.service_order.conflict_occupied', [
                'at' => $element->occupancy_updated_at?->format('d.m.Y H:i'),
            ]);
        }

        $order->forceFill([
            'has_conflict' => $notes !== [],
            'conflict_note' => $notes ? implode("\n", $notes) : null,
        ])->saveQuietly();

        return $notes !== [];
    }

    /**
     * Recalculates the price snapshot (only while the order is not confirmed).
     */
    public function recalculate(InfServiceOrder $order, ?int $userId = null): ?array
    {
        if ($order->status === InfServiceOrder::STATUS_CONFIRMED) {
            return null;
        }

        $result = $this->tariffs->priceServiceOrder($order->loadMissing('element'));
        $this->tariffs->snapshot($order, $result, $userId);

        return $result;
    }

    /**
     * Cancels an order on behalf of the customer or the infrastructure manager and books the fee.
     *
     * @return array{fee: float, rule_id: int|null, refund_policy: string|null}
     */
    public function cancel(InfServiceOrder $order, string $cause = 'customer', ?int $userId = null): array
    {
        $fee = $this->tariffs->changeFee($order, 'cancel', $cause);
        $this->tariffs->addChangeFee($order, 'cancel', $fee, $userId);
        $order->update(['status' => InfServiceOrder::STATUS_CANCELLED]);

        return $fee;
    }
}
