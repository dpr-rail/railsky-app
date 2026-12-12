<?php

namespace App\Services\Concerns;

use App\Models\InfElement;
use App\Models\InfPriceSheetVersion;
use App\Models\InfRailwayOperator;
use App\Models\InfServiceOrder;
use App\Models\InfTrainPathOrder;
use App\Models\Settings;
use App\Services\Pricing\TariffService;
use App\Services\ServiceOrderService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service order exchange with Reservail (part of ReservailSyncService).
 * Mirrors the train path order flow: pull/webhook in, status + price positions out.
 */
trait SyncsServiceOrders
{
    private const SERVICE_STATUS_TO_RESERVAIL = [
        InfServiceOrder::STATUS_OFFERED => 'angeboten',
        InfServiceOrder::STATUS_CONFIRMED => 'angenommen',
        InfServiceOrder::STATUS_REJECTED => 'abgelehnt_planer',
        InfServiceOrder::STATUS_CANCELLED => 'storniert_planer',
    ];

    /**
     * Pulls service orders whose status changed since $since.
     *
     * @return array{imported: int, updated: int, cancelled: int, skipped: int, error: string|null}
     */
    public function pullServiceOrdersForTenant(Settings $tenant, ?string $since = null): array
    {
        $stats = ['imported' => 0, 'updated' => 0, 'cancelled' => 0, 'skipped' => 0, 'error' => null];
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            $stats['error'] = 'Reservail nicht konfiguriert (URL oder Admin-Token fehlt).';

            return $stats;
        }

        try {
            $params = ['admin_token' => $config['admin_token']];
            if ($since) {
                $params['since'] = $since;
            }
            $response = Http::timeout(30)->get(rtrim($config['url'], '/').'/api/admin/get_pending_service_orders.php', $params);

            if (! $response->successful()) {
                $stats['error'] = "HTTP {$response->status()}: {$response->body()}";

                return $stats;
            }

            foreach ((array) $response->json('orders', []) as $data) {
                try {
                    $stats[$this->processServiceOrderFromPull($data, $tenant)]++;
                } catch (\Throwable $e) {
                    $stats['skipped']++;
                    $stats['error'] ??= "Service-Bestellung #{$data['id']}: ".$e->getMessage();
                    Log::error('Reservail: service order import failed', ['id' => $data['id'] ?? null, 'error' => $e->getMessage()]);
                }
            }

            $settings = $tenant->reservail_settings ?? [];
            $settings['last_service_pull_at'] = now()->toDateTimeString();
            $tenant->reservail_settings = $settings;
            $tenant->save();
        } catch (\Throwable $e) {
            $stats['error'] = $e->getMessage();
            Log::error('Reservail pullServiceOrdersForTenant failed', ['error' => $e->getMessage()]);
        }

        return $stats;
    }

    /**
     * Idempotent import/update of one service order. Returns imported|updated|cancelled|skipped.
     */
    public function processServiceOrderFromPull(array $data, Settings $tenant): string
    {
        $reservailId = (int) $data['id'];
        $status = $data['status'] ?? null;
        $order = InfServiceOrder::withTrashed()->where('reservail_order_id', $reservailId)->first();

        if (str_starts_with((string) $status, 'storniert')) {
            if ($order && $order->status !== InfServiceOrder::STATUS_CANCELLED) {
                $order->update(['status' => InfServiceOrder::STATUS_CANCELLED]);

                return 'cancelled';
            }

            return 'skipped';
        }

        if ($order) {
            return $this->updateServiceOrderFromPull($order, $data, $status);
        }

        if ($status !== 'bestellt') {
            return 'skipped';
        }

        $element = InfElement::where('reservail_service_id', $data['facility_id'] ?? 0)
            ->orWhere('id', $data['facility_railsky_id'] ?? 0)->first();
        if (! $element) {
            throw new \RuntimeException('Serviceeinrichtung nicht gefunden – Stammdaten-Sync ausführen.');
        }

        $order = InfServiceOrder::create($this->serviceOrderAttributes($data, $element) + [
            'status' => InfServiceOrder::STATUS_OPEN,
            'requested_at' => $data['created_at'] ?? now(),
            'reservail_order_id' => $reservailId,
            'reservail_source' => true,
        ]);

        $this->finalizeIncomingServiceOrder($order);
        $this->lockServiceOrderInReservail($order, $tenant);

        return 'imported';
    }

    private function updateServiceOrderFromPull(InfServiceOrder $order, array $data, ?string $status): string
    {
        // Customer changed the order or rejected the offer → reopen, take over changed fields, recalculate.
        if (in_array($status, ['bestellt', 'abgelehnt_besteller', 'ueberarbeitung_planer'], true)) {
            $element = InfElement::where('reservail_service_id', $data['facility_id'] ?? 0)->first() ?? $order->element;
            $changes = $this->serviceOrderAttributes($data, $element);
            $order->fill($changes);
            $order->status = $status === 'abgelehnt_besteller' ? InfServiceOrder::STATUS_REJECTED : InfServiceOrder::STATUS_OPEN;
            if ($status === 'bestellt' || $status === 'ueberarbeitung_planer') {
                $order->status = InfServiceOrder::STATUS_OPEN;
            }
            $order->save();
            if ($order->status === InfServiceOrder::STATUS_OPEN) {
                $this->finalizeIncomingServiceOrder($order);

                return 'updated';
            }

            return 'updated';
        }

        $target = match ($status) {
            'angenommen' => InfServiceOrder::STATUS_CONFIRMED,
            'angeboten' => InfServiceOrder::STATUS_OFFERED,
            default => null,
        };
        if ($target && $order->status !== $target && $status === 'angenommen' && $order->status === InfServiceOrder::STATUS_OFFERED) {
            $order->update(['status' => $target, 'confirmed_at' => now()]);

            return 'updated';
        }

        return 'skipped';
    }

    /**
     * @return array<string, mixed>
     */
    private function serviceOrderAttributes(array $data, InfElement $element): array
    {
        $operator = ! empty($data['company_id']) ? InfRailwayOperator::where('reservail_company_id', $data['company_id'])->first() : null;
        $trainOrder = ! empty($data['train_order_id']) ? InfTrainPathOrder::where('reservail_order_id', $data['train_order_id'])->first() : null;

        return [
            'element_id' => $element->id,
            'railway_operator_id' => $operator?->id,
            'train_path_order_id' => $trainOrder?->id,
            'from_dt' => $data['from_dt'],
            'to_dt' => $data['to_dt'],
            'quantity' => $data['quantity'] ?? null,
            'axles' => $data['axles'] ?? null,
            'wagons' => $data['wagons'] ?? null,
            'vehicles' => $data['vehicles'] ?? null,
            'length_m' => $data['length_m'] ?? null,
            'vehicle_ref' => $data['vehicle_ref'] ?? null,
            'voucher_code' => $data['voucher_code'] ?? null,
            'comment' => $data['comment'] ?? null,
        ];
    }

    /** Conflict check and price calculation for a freshly imported or changed open order. */
    private function finalizeIncomingServiceOrder(InfServiceOrder $order): void
    {
        app(ServiceOrderService::class)->checkConflicts($order);
        app(ServiceOrderService::class)->recalculate($order);
    }

    private function lockServiceOrderInReservail(InfServiceOrder $order, Settings $tenant): void
    {
        $this->postServiceStatus($order, 'bearbeitet', $tenant, withCharges: false);
    }

    /**
     * Webhook entry: service_order.placed|modified|cancelled → fetch the order and process it.
     */
    public function processServiceOrderWebhook(array $payload, Settings $tenant): void
    {
        $id = (int) ($payload['service_order_id'] ?? 0);
        $config = $this->getReservailConfig($tenant);
        if (! $id || ! $config) {
            return;
        }

        $response = Http::timeout(15)->get(rtrim($config['url'], '/').'/api/admin/get_pending_service_orders.php', [
            'admin_token' => $config['admin_token'],
            'order_id' => $id,
        ]);

        foreach ((array) $response->json('orders', []) as $data) {
            $this->processServiceOrderFromPull($data, $tenant);
        }
    }

    /**
     * Pushes the Railsky status (and the current price positions with an offer) to Reservail.
     */
    public function pushServiceOrderStatus(InfServiceOrder $order): void
    {
        if (! $order->reservail_source || ! $order->reservail_order_id) {
            return;
        }
        $status = self::SERVICE_STATUS_TO_RESERVAIL[$order->status] ?? null;
        if (! $status) {
            return;
        }

        $this->postServiceStatus($order, $status, Settings::current(), withCharges: true);
    }

    private function postServiceStatus(InfServiceOrder $order, string $status, ?Settings $tenant, bool $withCharges): void
    {
        $config = $this->getReservailConfig($tenant);
        if (! $config || ! $order->reservail_order_id) {
            return;
        }

        $body = [
            'service_order_id' => $order->reservail_order_id,
            'status' => $status,
            'railsky_service_order_id' => $order->id,
        ];

        if ($withCharges) {
            $body['charges'] = $order->currentCharges()->get()->map(fn ($c) => [
                'description' => $c->description,
                'quantity' => $c->quantity !== null ? (float) $c->quantity : null,
                'unit' => $c->unit,
                'unit_price' => $c->unit_price !== null ? (float) $c->unit_price : null,
                'amount' => (float) $c->amount,
                'type' => $c->type,
                'tax_rate' => $c->tax_rate !== null ? (float) $c->tax_rate : null,
            ])->all();
        }

        try {
            $response = Http::timeout(10)->post(
                rtrim($config['url'], '/').'/api/set_service_status.php?token='.urlencode($config['api_token']),
                $body
            );
            if (! $response->successful()) {
                Log::warning('Reservail pushServiceOrderStatus failed', ['id' => $order->id, 'status' => $response->status(), 'body' => $response->body()]);
            }
        } catch (\Throwable $e) {
            Log::error('Reservail pushServiceOrderStatus failed', ['id' => $order->id, 'error' => $e->getMessage()]);
        }
    }

    // ----------------------------------------------------------- pricing sync

    /**
     * Pushes tariffs, discounts and change fee rules to Reservail (replacing what is there).
     *
     * @return array<string, int>
     */
    public function syncPricingRules(Settings $tenant): array
    {
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            return [];
        }
        $tariffs = app(TariffService::class);
        $kinds = [
            'tariff' => $tariffs->tariffRules(),
            'discount' => $tariffs->discountRules(),
            'change_fee_rule' => $tariffs->changeFeeRules(),
        ];

        $counts = [];
        foreach ($kinds as $kind => $rules) {
            try {
                $response = Http::timeout(20)->post(
                    rtrim($config['url'], '/').'/api/admin/sync_pricing.php?admin_token='.urlencode($config['admin_token']),
                    [
                        'kind' => $kind,
                        'replace' => true,
                        'rules' => array_map(fn ($r) => ['railsky_id' => $r['id'], 'is_active' => $r['is_active'] ?? true, 'payload' => $r], $rules),
                    ]
                );
                $counts[$kind] = $response->successful() ? count($rules) : 0;
            } catch (\Throwable $e) {
                Log::error('Reservail syncPricingRules failed', ['kind' => $kind, 'error' => $e->getMessage()]);
                $counts[$kind] = 0;
            }
        }

        return $counts;
    }

    public function syncPriceSheet(InfPriceSheetVersion $version, Settings $tenant): bool
    {
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            return false;
        }

        try {
            $response = Http::timeout(20)->post(
                rtrim($config['url'], '/').'/api/admin/sync_pricing.php?admin_token='.urlencode($config['admin_token']),
                ['price_sheet' => [
                    'railsky_id' => $version->id,
                    'title' => $version->title,
                    'valid_from' => $version->valid_from->toDateString(),
                    'published_at' => $version->published_at->toDateTimeString(),
                    'html' => $version->rendered_html,
                ]]
            );

            if ($response->successful()) {
                $version->update(['reservail_sheet_id' => $version->id]);

                return true;
            }
        } catch (\Throwable $e) {
            Log::error('Reservail syncPriceSheet failed', ['id' => $version->id, 'error' => $e->getMessage()]);
        }

        return false;
    }
}
