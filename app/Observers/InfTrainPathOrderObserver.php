<?php

namespace App\Observers;

use App\Models\InfTrainPath;
use App\Models\InfTrainPathOrder;
use App\Services\TrassenFlixSyncService;
use Illuminate\Support\Facades\Log;

/**
 * Watches InfTrainPathOrder for status changes and pushes relevant statuses
 * back to TrassenFlix when the order originated from there.
 */
class InfTrainPathOrderObserver
{
    private const PUSH_STATUSES = [
        InfTrainPathOrder::STATUS_OFFERED,
        InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED,
        InfTrainPathOrder::STATUS_CONFIRMED,
        InfTrainPathOrder::STATUS_REJECTED,
        InfTrainPathOrder::STATUS_CANCELLED,
    ];

    public function updated(InfTrainPathOrder $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        // Cascade terminal statuses to all active trainPaths
        if ($order->status === InfTrainPathOrder::STATUS_CONFIRMED) {
            $order->trainPaths()
                ->whereNotIn('status', [InfTrainPath::STATUS_REJECTED, InfTrainPath::STATUS_CANCELLED])
                ->update(['status' => InfTrainPath::STATUS_CONFIRMED]);
        } elseif ($order->status === InfTrainPathOrder::STATUS_CANCELLED) {
            $order->trainPaths()
                ->whereNotIn('status', [InfTrainPath::STATUS_REJECTED, InfTrainPath::STATUS_CANCELLED])
                ->update(['status' => InfTrainPath::STATUS_CANCELLED]);
        }

        if (! $order->trassenflix_source || ! $order->trassenflix_order_id) {
            return;
        }

        if (! in_array($order->status, self::PUSH_STATUSES, true)) {
            return;
        }

        try {
            app(TrassenFlixSyncService::class)->pushOrderStatus($order);
        } catch (\Throwable $e) {
            Log::error('InfTrainPathOrderObserver: pushOrderStatus failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
