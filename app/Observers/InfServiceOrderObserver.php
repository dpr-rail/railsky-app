<?php

namespace App\Observers;

use App\Models\InfServiceOrder;
use App\Services\Pricing\TariffService;
use App\Services\ReservailSyncService;
use Illuminate\Support\Facades\Log;

/**
 * Pushes status changes of Reservail service orders back to Reservail
 * (an offer carries the current price positions).
 */
class InfServiceOrderObserver
{
    public function updated(InfServiceOrder $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        // An offer always carries a price: make sure a snapshot exists.
        if ($order->status === InfServiceOrder::STATUS_OFFERED && ! $order->currentCharges()->exists()) {
            app(TariffService::class)->snapshot($order, app(TariffService::class)->priceServiceOrder($order));
        }

        if ($order->status === InfServiceOrder::STATUS_CONFIRMED && ! $order->confirmed_at) {
            $order->forceFill(['confirmed_at' => now()])->saveQuietly();
        }

        try {
            app(ReservailSyncService::class)->pushServiceOrderStatus($order);
        } catch (\Throwable $e) {
            Log::error('Reservail service order push failed', ['id' => $order->id, 'error' => $e->getMessage()]);
        }
    }
}
