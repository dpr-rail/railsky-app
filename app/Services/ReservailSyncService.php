<?php

namespace App\Services;

use App\Models\InfElement;
use App\Models\InfElementTypeAttribute;
use App\Models\InfLine;
use App\Models\InfRailwayOperator;
use App\Models\InfStopType;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOrder;
use App\Models\InfTrainPathOrderDocument;
use App\Models\Settings;
use App\Services\Concerns\SyncsServiceOrders;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Handles bidirectional synchronisation between Reservail (PHP webshop)
 * and Railsky (Laravel). Railsky is the master for Stammdaten; Reservail
 * is the customer-facing ordering system.
 *
 * Directions:
 *  Reservail → Railsky: incoming webhooks (order.placed, order.modified, etc.)
 *  Railsky → Reservail: status push via set_status.php API
 *  Railsky → Reservail: master-data push via admin API (companies/routes/locations)
 */
class ReservailSyncService
{
    use SyncsServiceOrders;

    // =========================================================================
    // Incoming: Reservail webhook → Railsky
    // =========================================================================

    /**
     * Holt ausstehende Bestellungen von Reservail und verarbeitet sie.
     * Wird vom Artisan-Command UND vom Filament-Button aufgerufen.
     * Gibt Statistik zurück: ['imported' => N, 'cancelled' => N, 'skipped' => N, 'error' => ?string]
     */
    public function pullForTenant(Settings $tenant, ?string $since = null): array
    {
        $stats = ['imported' => 0, 'cancelled' => 0, 'skipped' => 0, 'error' => null];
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

            $response = Http::timeout(30)->get(
                rtrim($config['url'], '/').'/api/admin/get_pending_orders.php',
                $params
            );

            if (! $response->successful()) {
                $stats['error'] = "HTTP {$response->status()}: {$response->body()}";

                return $stats;
            }

            $orders = $response->json();
            if (! is_array($orders)) {
                $stats['error'] = 'Unerwartete Antwort vom Reservail-Endpunkt.';

                return $stats;
            }

            foreach ($orders as $order) {
                try {
                    $result = $this->processOrderFromPull($order, $tenant);
                    $stats[$result]++;
                } catch (\Throwable $e) {
                    $stats['skipped']++;
                    Log::error('Reservail: Bestellung konnte nicht verarbeitet werden', [
                        'reservail_id' => $order['id'] ?? null,
                        'error' => $e->getMessage(),
                    ]);
                    if (empty($stats['error'])) {
                        $stats['error'] = "Fehler bei Bestellung #{$order['id']}: ".$e->getMessage();
                    }
                }
            }

            // Zeitstempel des letzten erfolgreichen Pulls speichern
            $settings = $tenant->reservail_settings ?? [];
            $settings['last_pull_at'] = now()->toDateTimeString();
            $tenant->reservail_settings = $settings;
            $tenant->save();

        } catch (\Throwable $e) {
            $stats['error'] = $e->getMessage();
            Log::error('Reservail pullForTenant failed', ['tenant' => $tenant->id, 'error' => $e->getMessage()]);
        }

        return $stats;
    }

    /**
     * Verarbeitet eine einzelne Bestellung aus dem Pull-Endpunkt.
     * Gibt 'imported', 'cancelled' oder 'skipped' zurück.
     */
    public function processOrderFromPull(array $order, Settings $tenant): string
    {
        $reservailId = (int) $order['id'];
        $status = $order['status'] ?? null;

        $existing = InfTrainPathOrder::where('reservail_order_id', $reservailId)->first();

        if ($status === 'bestellt' && $existing === null) {
            $this->createOrderFromPull($order, $reservailId, $tenant);

            return 'imported';
        }

        if ($status === 'bestellt' && $existing !== null) {
            $this->updateOrderFromPull($existing, $order, $tenant);

            // Überarbeitung: Besteller hat abgelehnte Bestellung neu eingereicht → wieder öffnen
            if ($existing->status === InfTrainPathOrder::STATUS_REJECTED) {
                $this->appendComment($existing, null, 'Bestellung vom Besteller überarbeitet und neu eingereicht');
                // Einzelne abgelehnte Trassen ebenfalls zurücksetzen
                $existing->trainPaths()
                    ->where('status', InfTrainPath::STATUS_REJECTED)
                    ->update(['status' => InfTrainPath::STATUS_REQUESTED, 'is_processed' => false]);
                $existing->update(['status' => InfTrainPathOrder::STATUS_OPEN]);
                $this->lockOrderInReservail($reservailId, $tenant);

                return 'imported';
            }

            return 'skipped';
        }

        if ($status === 'storniert'
            && $existing !== null
            && $existing->status !== InfTrainPathOrder::STATUS_CANCELLED
        ) {
            $existing->update(['status' => InfTrainPathOrder::STATUS_CANCELLED]);

            return 'cancelled';
        }

        if ($status === 'angenommen'
            && $existing !== null
            && ! in_array($existing->status, [
                InfTrainPathOrder::STATUS_CONFIRMED,
                InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED,
            ])
        ) {
            $existing->update(['status' => InfTrainPathOrder::STATUS_CONFIRMED, 'confirmed_at' => now()]);

            return 'imported';
        }

        if ($status === 'teilweise_angeboten'
            && $existing !== null
            && $existing->status !== InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED
        ) {
            $existing->update(['status' => InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED]);

            return 'imported';
        }

        if ($status === 'angeboten'
            && $existing !== null
            && $existing->status !== InfTrainPathOrder::STATUS_OFFERED
        ) {
            $existing->update(['status' => InfTrainPathOrder::STATUS_OFFERED]);

            return 'imported';
        }

        // abgelehnt_planer: Planer hat abgelehnt (Railsky pushes this), Besteller wartet → stay rejected
        if ($status === 'abgelehnt_planer') {
            // This status is pushed BY Railsky; seeing it in pull means Railsky already has rejected.
            return 'skipped';
        }

        // abgelehnt_besteller: Besteller lehnte Planer-Angebot ab → Planer muss neu anbieten → open in Railsky
        if ($status === 'abgelehnt_besteller') {
            if ($existing && ! in_array($existing->status, [
                InfTrainPathOrder::STATUS_CANCELLED,
            ])) {
                $this->appendComment($existing, null, 'Angebot vom Besteller abgelehnt');
                $existing->update(['status' => InfTrainPathOrder::STATUS_OPEN]);
            }

            return 'imported';
        }

        // ueberarbeitung_planer: Besteller wünscht Revision → Planer handelt → open in Railsky
        if ($status === 'ueberarbeitung_planer') {
            if ($existing && ! in_array($existing->status, [
                InfTrainPathOrder::STATUS_CANCELLED,
            ])) {
                $this->appendComment($existing, null, 'Überarbeitung vom Besteller gewünscht');
                $existing->update(['status' => InfTrainPathOrder::STATUS_OPEN]);
            }

            return 'imported';
        }

        // storniert_besteller / storniert_planer: beide = cancelled in Railsky
        if (in_array($status, ['storniert_besteller', 'storniert_planer'])) {
            if ($existing && $existing->status !== InfTrainPathOrder::STATUS_CANCELLED) {
                $existing->update(['status' => InfTrainPathOrder::STATUS_CANCELLED]);
            }

            return 'imported';
        }

        // 'abgelehnt' = legacy status (set by old code). Treat as abgelehnt_planer (no change needed).
        if ($status === 'abgelehnt') {
            return 'skipped';
        }

        return 'skipped';
    }

    private function createOrderFromPull(array $detail, int $reservailId, Settings $tenant): void
    {
        $line = $this->findLine($detail['route_id'] ?? null, $tenant);
        $operator = $this->findRailwayOperator($detail['company_id'] ?? null, $tenant);

        $firstDep = $detail['departure'] ?? ($detail['trassen'][0]['departure'] ?? '?');
        $firstArr = $detail['arrival'] ?? ($detail['trassen'][0]['arrival'] ?? '?');
        $order = InfTrainPathOrder::create([
            'line_id' => $line?->id,
            'railway_operator_id' => $operator?->id,
            'title' => sprintf(
                'Reservail #%d – %s → %s',
                $reservailId,
                $firstDep,
                $firstArr
            ),
            'status' => InfTrainPathOrder::STATUS_OPEN,
            'notes' => $this->buildNotesFromDetail($detail),
            'reservail_order_id' => $reservailId,
            'reservail_source' => true,
            'reservail_no_offer' => (bool) ($detail['no_offer'] ?? false),
        ]);

        $this->createTrainPathsFromDates($order, $detail, $line, $operator);
        $this->syncOrderFiles($order, $detail['files'] ?? [], $tenant);

        // Bestellung in Reservail sofort auf 'bearbeitet' setzen →
        // Kunde kann sie nicht mehr bearbeiten
        $this->lockOrderInReservail($reservailId, $tenant);
    }

    private function updateOrderFromPull(InfTrainPathOrder $order, array $detail, Settings $tenant): void
    {
        $order->update(['notes' => $this->buildNotesFromDetail($detail)]);
        $this->syncOrderFiles($order, $detail['files'] ?? [], $tenant);
    }

    private function lockOrderInReservail(int $reservailOrderId, Settings $tenant): void
    {
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            return;
        }

        try {
            Http::timeout(10)->post(
                rtrim($config['url'], '/').'/api/set_status.php?token='.urlencode($config['api_token']),
                ['order_id' => $reservailOrderId, 'status' => 'bearbeitet']
            );
        } catch (\Throwable $e) {
            Log::warning('Reservail lockOrder failed', ['id' => $reservailOrderId, 'error' => $e->getMessage()]);
        }
    }

    public function processWebhook(array $payload, Settings $tenant): void
    {
        $event = $payload['event'] ?? null;
        $orderId = (int) ($payload['order_id'] ?? 0);

        if (is_string($event) && str_starts_with($event, 'service_order.')) {
            $this->processServiceOrderWebhook($payload, $tenant);

            return;
        }

        if (! $event || ! $orderId) {
            Log::warning('Reservail webhook: missing event or order_id', $payload);

            return;
        }

        match ($event) {
            'order.placed' => $this->handleOrderPlaced($payload, $orderId, $tenant),
            'order.modified' => $this->handleOrderModified($payload, $orderId, $tenant),
            'order.cancelled' => $this->handleOrderCancelled($orderId, $tenant),
            'offer.accepted' => $this->handleOfferAccepted($orderId, $tenant),
            'offer.rejected' => $this->handleOfferRejected($orderId, $tenant),
            'change.requested' => $this->handleChangeRequested($orderId, $tenant),
            default => Log::info("Reservail webhook: unknown event '{$event}'"),
        };
    }

    private function handleOrderPlaced(array $payload, int $reservailOrderId, Settings $tenant): void
    {
        // Avoid duplicates
        if (InfTrainPathOrder::where('reservail_order_id', $reservailOrderId)->exists()) {
            $this->handleOrderModified($payload, $reservailOrderId, $tenant);

            return;
        }

        // Fetch full order details from Reservail API
        $detail = $this->fetchOrderDetail($reservailOrderId, $tenant);
        if (! $detail) {
            return;
        }

        // Resolve master data via stored IDs
        $line = $this->findLine($detail['route_id'] ?? null, $tenant);
        $operator = $this->findRailwayOperator($detail['company_id'] ?? null, $tenant);

        $firstDep = $detail['departure'] ?? ($detail['trassen'][0]['departure'] ?? '?');
        $firstArr = $detail['arrival'] ?? ($detail['trassen'][0]['arrival'] ?? '?');
        $order = InfTrainPathOrder::create([
            'line_id' => $line?->id,
            'railway_operator_id' => $operator?->id,
            'title' => sprintf(
                'Reservail #%d – %s → %s',
                $reservailOrderId,
                $firstDep,
                $firstArr
            ),
            'status' => InfTrainPathOrder::STATUS_OPEN,
            'notes' => $this->buildNotesFromDetail($detail),
            'reservail_order_id' => $reservailOrderId,
            'reservail_source' => true,
            'reservail_no_offer' => (bool) ($detail['no_offer'] ?? false),
        ]);

        $this->createTrainPathsFromDates($order, $detail, $line, $operator);
        $this->syncOrderFiles($order, $detail['files'] ?? [], $tenant);

        // Bestellung in Reservail sperren (Kunde kann sie nicht mehr bearbeiten)
        $this->lockOrderInReservail($reservailOrderId, $tenant);
    }

    private function handleOrderModified(array $payload, int $reservailOrderId, Settings $tenant): void
    {
        $order = InfTrainPathOrder::where('reservail_order_id', $reservailOrderId)->first();
        if (! $order) {
            return;
        }

        $this->appendComment($order, $payload['comment'] ?? null, 'Reservail');

        // Fetch full order including cancelled trassen for reconciliation
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            return;
        }

        try {
            $resp = Http::timeout(15)->get(
                rtrim($config['url'], '/').'/api/admin/get_pending_orders.php',
                ['admin_token' => $config['admin_token'], 'order_id' => $reservailOrderId]
            );
            if (! $resp->successful()) {
                return;
            }

            $orders = $resp->json();
            $detail = is_array($orders) ? ($orders[0] ?? null) : null;
            if (! $detail) {
                return;
            }

            $this->syncOrderFiles($order, $detail['files'] ?? [], $tenant);

            // Reconcile cancelled trassen
            $order->load('trainPaths.operatingDays');
            foreach ($detail['trassen'] ?? [] as $trasse) {
                if (empty($trasse['is_cancelled'])) {
                    continue;
                }
                $date = $trasse['operation_date'] ?? null;
                $trainNumber = (int) ($trasse['train_number'] ?? 0);
                if (! $date || ! $trainNumber) {
                    continue;
                }

                foreach ($order->trainPaths as $path) {
                    if ((int) $path->train_number !== $trainNumber) {
                        continue;
                    }
                    $path->operatingDays()->where('operating_date', $date)->delete();
                    if ($path->operatingDays()->count() === 0) {
                        $path->updateQuietly(['status' => InfTrainPath::STATUS_CANCELLED]);
                    }
                    break;
                }
            }
        } catch (\Throwable $e) {
            Log::error('Reservail handleOrderModified reconciliation failed', [
                'order_id' => $reservailOrderId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function handleOrderCancelled(int $reservailOrderId, Settings $tenant): void
    {
        $order = InfTrainPathOrder::where('reservail_order_id', $reservailOrderId)->first();
        if ($order && $order->reservail_source) {
            $order->update(['status' => InfTrainPathOrder::STATUS_CANCELLED]);
        }
    }

    private function handleOfferAccepted(int $reservailOrderId, Settings $tenant): void
    {
        $order = InfTrainPathOrder::where('reservail_order_id', $reservailOrderId)->first();
        if ($order && $order->reservail_source) {
            $order->update(['status' => InfTrainPathOrder::STATUS_CONFIRMED, 'confirmed_at' => now()]);
        }
    }

    private function handleOfferRejected(int $reservailOrderId, Settings $tenant): void
    {
        // Customer rejected the planner's offer → planner needs to revise → back to open
        $order = InfTrainPathOrder::where('reservail_order_id', $reservailOrderId)->first();
        if ($order && $order->reservail_source) {
            $this->appendComment($order, null, 'Angebot vom Besteller abgelehnt');
            $order->update(['status' => InfTrainPathOrder::STATUS_OPEN]);
        }
    }

    private function handleChangeRequested(int $reservailOrderId, Settings $tenant): void
    {
        // Customer requested revision after acceptance → planner needs to re-work → back to open
        $order = InfTrainPathOrder::where('reservail_order_id', $reservailOrderId)->first();
        if ($order && $order->reservail_source) {
            $this->appendComment($order, null, 'Überarbeitung vom Besteller gewünscht');
            $order->update(['status' => InfTrainPathOrder::STATUS_OPEN]);
        }
    }

    // =========================================================================
    // Outgoing: Railsky → Reservail (status push)
    // =========================================================================

    public function pushOrderStatus(InfTrainPathOrder $order): void
    {
        if (! $order->reservail_source || ! $order->reservail_order_id) {
            return;
        }

        $tenant = Settings::current();
        $config = $this->getReservailConfig($tenant);

        if (! $config) {
            return;
        }

        $reservailStatus = $this->mapStatusToReservail($order);
        if (! $reservailStatus) {
            return;
        }

        try {
            $response = Http::timeout(10)->post(
                rtrim($config['url'], '/').'/api/set_status.php?token='.urlencode($config['api_token']),
                [
                    'order_id' => $order->reservail_order_id,
                    'status' => $reservailStatus,
                    'comment' => $order->notes ? substr($order->notes, 0, 500) : null,
                ]
            );

            if (! $response->successful()) {
                Log::error('Reservail status push failed', [
                    'order_id' => $order->id,
                    'reservail_order' => $order->reservail_order_id,
                    'status' => $reservailStatus,
                    'http_status' => $response->status(),
                    'body' => $response->body(),
                ]);
            } else {
                Log::info('Reservail status push OK', [
                    'order_id' => $order->id,
                    'reservail_order' => $order->reservail_order_id,
                    'status' => $reservailStatus,
                    'response' => $response->json(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Reservail status push exception', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Pushes the order-summary Buchfahrplan PDF to Reservail so the customer can download it.
     * Returns an error string on failure, null on success.
     */
    public function pushBuchfahrplan(InfTrainPathOrder $order): ?string
    {
        if (! $order->reservail_source || ! $order->reservail_order_id) {
            return 'Bestellung ist keine Reservail-Bestellung.';
        }

        $tenant = Settings::current();
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            return 'Reservail nicht konfiguriert.';
        }

        try {
            $order->loadMissing('trainPaths');
            $trainPathIds = $order->trainPaths->pluck('id')->toArray();

            $pdfBytes = app(InfBuchfahrplanPdfService::class)
                ->generateCombinedRaw($trainPathIds, null, true);
            $filename = "Buchfahrplan_{$order->order_number}.pdf";

            $response = Http::timeout(30)
                ->attach('file', $pdfBytes, $filename)
                ->post(
                    rtrim($config['url'], '/').'/api/admin/receive_document.php?admin_token='.urlencode($config['admin_token']),
                    ['order_id' => $order->reservail_order_id]
                );

            if (! $response->successful()) {
                Log::error('Reservail pushBuchfahrplan failed', [
                    'order_id' => $order->id,
                    'http_status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return "HTTP {$response->status()}: {$response->body()}";
            }

            return null;
        } catch (\Throwable $e) {
            Log::error('Reservail pushBuchfahrplan exception', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);

            return $e->getMessage();
        }
    }

    private function mapStatusToReservail(InfTrainPathOrder $order): ?string
    {
        return match ($order->status) {
            InfTrainPathOrder::STATUS_OFFERED => 'angeboten',
            InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED => $order->reservail_no_offer
                ? 'angenommen'
                : 'teilweise_angeboten',
            InfTrainPathOrder::STATUS_CONFIRMED => 'angenommen',
            InfTrainPathOrder::STATUS_REJECTED => 'abgelehnt_planer',
            InfTrainPathOrder::STATUS_CANCELLED => 'storniert_planer',
            default => null, // open: Reservail already knows via lockOrder
        };
    }

    public function reopenInReservail(InfTrainPathOrder $order): void
    {
        $config = $this->getReservailConfig(Settings::current());
        if (! $config) {
            return;
        }

        try {
            Http::timeout(10)->post(
                rtrim($config['url'], '/').'/api/set_status.php?token='.urlencode($config['api_token']),
                [
                    'order_id' => $order->reservail_order_id,
                    'status' => 'bearbeitet',
                    'comment' => 'Bestellung in Railsky wiedereröffnet.',
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Reservail reopenOrder failed', ['id' => $order->reservail_order_id, 'error' => $e->getMessage()]);
        }
    }

    private function appendComment(InfTrainPathOrder $order, ?string $comment, string $source): void
    {
        if (! $comment) {
            return;
        }
        $prefix = now()->format('d.m.Y H:i')." [{$source}]: ";
        $current = $order->notes ?? '';
        $order->updateQuietly(['notes' => trim($current."\n".$prefix.$comment)]);
    }

    // =========================================================================
    // Outgoing: Railsky → Reservail (master data push)
    // =========================================================================

    public function syncAllMasterData(Settings $tenant): array
    {
        $result = ['companies' => 0, 'routes' => 0, 'locations' => 0, 'stop_types' => [], 'service_facilities' => 0];

        $operators = InfRailwayOperator::all();
        foreach ($operators as $operator) {
            $this->syncRailwayOperator($operator, $tenant);
            $result['companies']++;
        }

        $lines = InfLine::all();
        foreach ($lines as $line) {
            $this->syncLine($line, $tenant);
            $result['routes']++;

            if ($line->reservail_route_id) {
                $elements = $this->getOperationalPointElements($line->id);
                foreach ($elements as $index => $element) {
                    $this->syncElement($element, $line->reservail_route_id, $tenant, $index + 1);
                    $result['locations']++;
                }
            }
        }

        $result['stop_types'] = $this->syncStopTypes($tenant);

        $result['service_facilities'] = $this->syncServiceFacilities($tenant);
        $result['pricing'] = $this->syncPricingRules($tenant);

        return $result;
    }

    /**
     * Push all service facilities (Serviceeinrichtungen) to Reservail.
     * Locations (Betriebsstellen) must have been synced before.
     *
     * @return int number of facilities synced successfully
     */
    public function syncServiceFacilities(Settings $tenant): int
    {
        $count = 0;

        InfElement::serviceFacilities()->with('elementType')->orderBy('line_id')->orderBy('km_from')->get()
            ->each(function (InfElement $facility, int $index) use ($tenant, &$count) {
                if ($this->syncServiceFacility($facility, $tenant, $index + 1)) {
                    $count++;
                }
            });

        return $count;
    }

    /**
     * Returns the operational point (Betriebsstelle) a facility belongs to: the closest ancestor
     * of that type, else the operational point on the same line nearest by km.
     */
    public function resolveFacilityLocation(InfElement $facility): ?InfElement
    {
        $isOp = fn (InfElement $e) => $e->elementType?->code === 'operational_point';

        $node = $facility;
        while ($node) {
            if ($isOp($node)) {
                return $node;
            }
            $node = $node->parent_id ? InfElement::with('elementType')->find($node->parent_id) : null;
        }

        $km = $facility->km_from;
        $candidates = $this->getOperationalPointElements($facility->line_id);

        return $km === null
            ? $candidates->first()
            : $candidates->sortBy(fn (InfElement $e) => abs((float) $e->km_from - (float) $km))->first();
    }

    /**
     * Collects the service-relevant attribute values of an element as code => value.
     *
     * @return array<string, mixed>
     */
    public function serviceFacilityAttributes(InfElement $facility): array
    {
        $codes = InfElementTypeAttribute::where('element_type_id', $facility->element_type_id)
            ->pluck('attribute_code', 'id');

        $result = [];
        foreach ($facility->attributeValues as $value) {
            $code = $codes[$value->attribute_id] ?? null;
            if (! $code) {
                continue;
            }
            $result[$code] = $value->value_decimal ?? $value->value_integer ?? $value->value_boolean ?? $value->value_string ?? $value->value_json;
        }

        return $result;
    }

    public function syncServiceFacility(InfElement $facility, Settings $tenant, int $sortOrder = 0): bool
    {
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            return false;
        }

        $location = $this->resolveFacilityLocation($facility);
        if (! $location) {
            return false;
        }

        // Ensure the location exists in Reservail (a facility may sit on a non-synced element).
        $line = InfLine::find($location->line_id);
        if (! $location->reservail_location_id && $line?->reservail_route_id) {
            $this->syncElement($location, $line->reservail_route_id, $tenant);
            $location->refresh();
        }
        if (! $location->reservail_location_id || ! $line?->reservail_route_id) {
            return false;
        }

        try {
            $response = Http::timeout(10)->post(
                rtrim($config['url'], '/').'/api/admin/sync_service_facility.php?admin_token='.urlencode($config['admin_token']),
                [
                    'railsky_id' => $facility->id,
                    'route_id' => $line->reservail_route_id,
                    'location_id' => $location->reservail_location_id,
                    'name' => $facility->name ?: $facility->code,
                    'service_kind' => $facility->resolvedServiceKind() ?? 'other',
                    'attributes' => $this->serviceFacilityAttributes($facility),
                    'occupancy' => $facility->current_occupancy_state ? [
                        'state' => $facility->current_occupancy_state,
                        'occupied_length_m' => $facility->current_occupied_length_m,
                        'occupied_percent' => $facility->current_occupied_percent,
                        'measured_at' => $facility->occupancy_updated_at?->toIso8601String(),
                    ] : null,
                    'is_active' => $facility->state === InfElement::STATE_OPERATIONAL,
                    'sort_order' => $sortOrder,
                ]
            );

            if ($response->successful() && ($serviceId = $response->json('service_id'))) {
                $facility->withoutEvents(fn () => $facility->update(['reservail_service_id' => $serviceId]));

                return true;
            }
        } catch (\Throwable $e) {
            Log::error('Reservail syncServiceFacility failed', ['id' => $facility->id, 'error' => $e->getMessage()]);
        }

        return false;
    }

    public function syncRailwayOperator(InfRailwayOperator $operator, Settings $tenant): void
    {
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            return;
        }

        try {
            $response = Http::timeout(10)->post(
                rtrim($config['url'], '/').'/api/admin/sync_company.php?admin_token='.urlencode($config['admin_token']),
                ['railsky_id' => $operator->id, 'name' => $operator->name]
            );

            if ($response->successful()) {
                $companyId = $response->json('company_id');
                if ($companyId) {
                    $operator->withoutEvents(fn () => $operator->update(['reservail_company_id' => $companyId]));
                }
            }
        } catch (\Throwable $e) {
            Log::error('Reservail syncRailwayOperator failed', ['id' => $operator->id, 'error' => $e->getMessage()]);
        }
    }

    public function syncLine(InfLine $line, Settings $tenant): void
    {
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            return;
        }

        try {
            $response = Http::timeout(10)->post(
                rtrim($config['url'], '/').'/api/admin/sync_route.php?admin_token='.urlencode($config['admin_token']),
                ['railsky_id' => $line->id, 'name' => $line->name]
            );

            if ($response->successful()) {
                $routeId = $response->json('route_id');
                if ($routeId) {
                    $line->withoutEvents(fn () => $line->update(['reservail_route_id' => $routeId]));
                }
            }
        } catch (\Throwable $e) {
            Log::error('Reservail syncLine failed', ['id' => $line->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Returns only elements with element type 'operational_point' (Betriebsstelle).
     * These are the only stops relevant for Reservail order routing.
     */
    public function getOperationalPointElements(int $lineId): Collection
    {
        return InfElement::where('line_id', $lineId)
            ->whereNotNull('name')
            ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
            ->orderBy('km_from')
            ->get();
    }

    public function syncElement(InfElement $element, int $reservailRouteId, Settings $tenant, int $sortOrder = 0): void
    {
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            return;
        }

        try {
            $response = Http::timeout(10)->post(
                rtrim($config['url'], '/').'/api/admin/sync_location.php?admin_token='.urlencode($config['admin_token']),
                [
                    'railsky_id' => $element->id,
                    'route_id' => $reservailRouteId,
                    'name' => $element->name,
                    'sort_order' => $sortOrder,
                ]
            );

            if ($response->successful()) {
                $locationId = $response->json('location_id');
                if ($locationId) {
                    $element->withoutEvents(fn () => $element->update(['reservail_location_id' => $locationId]));
                }
            }
        } catch (\Throwable $e) {
            Log::error('Reservail syncElement failed', ['id' => $element->id, 'error' => $e->getMessage()]);
        }
    }

    public function syncStopTypes(Settings $tenant): array
    {
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            return ['synced' => 0, 'errors' => []];
        }

        $synced = 0;
        $errors = [];

        InfStopType::where('is_active', true)->orderBy('sort_order')->each(function ($st) use ($config, &$synced, &$errors) {
            try {
                $response = Http::timeout(10)->post(
                    rtrim($config['url'], '/').'/api/admin/sync_stop_type.php?admin_token='.urlencode($config['admin_token']),
                    [
                        'railsky_id' => $st->id,
                        'code' => $st->code,
                        'name_de' => $st->label_de,
                        'name_en' => $st->label_en,
                        'sort_order' => $st->sort_order,
                        'is_active' => $st->is_active ? 1 : 0,
                    ]
                );

                if ($response->successful()) {
                    $synced++;
                } else {
                    $errors[] = "StopType {$st->code}: HTTP ".$response->status();
                }
            } catch (\Throwable $e) {
                $errors[] = "StopType {$st->code}: ".$e->getMessage();
                Log::error('Reservail syncStopTypes failed', ['code' => $st->code, 'error' => $e->getMessage()]);
            }
        });

        return ['synced' => $synced, 'errors' => $errors];
    }

    // =========================================================================
    // File sync
    // =========================================================================

    private function syncOrderFiles(InfTrainPathOrder $order, array $files, Settings $tenant): void
    {
        $config = $this->getReservailConfig($tenant);
        if (! $config || empty($files)) {
            return;
        }

        foreach ($files as $file) {
            $reservailFilename = $file['filename'] ?? null;
            if (! $reservailFilename) {
                continue;
            }

            // Skip already imported files
            if (InfTrainPathOrderDocument::where('inf_train_path_order_id', $order->id)
                ->where('reservail_filename', $reservailFilename)
                ->exists()) {
                continue;
            }

            try {
                $downloadUrl = rtrim($config['url'], '/')
                    .'/shop/download_order_files.php?id='.$order->reservail_order_id
                    .'&file='.urlencode($reservailFilename)
                    .'&token='.urlencode($config['api_token']);

                $response = Http::timeout(30)->get($downloadUrl);

                if (! $response->successful()) {
                    continue;
                }

                $originalName = $file['original_name'] ?? $reservailFilename;
                $ext = pathinfo($originalName, PATHINFO_EXTENSION);
                $storedName = sprintf('tf_%d_%s.%s', $order->reservail_order_id, uniqid(), $ext);
                $storagePath = sprintf('reservail/%d/%d/%s', Settings::current()->id, $order->id, $storedName);

                Storage::disk('local')->put($storagePath, $response->body());

                InfTrainPathOrderDocument::create([
                    'inf_train_path_order_id' => $order->id,
                    'filename' => $storedName,
                    'original_name' => $originalName,
                    'disk' => 'local',
                    'path' => $storagePath,
                    'reservail_filename' => $reservailFilename,
                    'direction' => InfTrainPathOrderDocument::DIRECTION_FROM_RESERVAIL,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Reservail file sync failed', [
                    'file' => $reservailFilename,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    private function fetchOrderDetail(int $reservailOrderId, Settings $tenant): ?array
    {
        $config = $this->getReservailConfig($tenant);
        if (! $config) {
            return null;
        }

        try {
            $response = Http::timeout(10)->get(
                rtrim($config['url'], '/').'/api/get_order.php',
                ['id' => $reservailOrderId, 'token' => $config['api_token']]
            );

            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::error('Reservail fetchOrderDetail failed', ['id' => $reservailOrderId, 'error' => $e->getMessage()]);

            return null;
        }
    }

    private function findLine(?int $reservailRouteId, Settings $tenant): ?InfLine
    {
        if (! $reservailRouteId) {
            return null;
        }
        $line = InfLine::where('reservail_route_id', $reservailRouteId)->first();
        if (! $line) {
            Log::warning("Reservail: no InfLine mapped for route_id={$reservailRouteId}. Run Stammdaten-Sync first.");
        }

        return $line;
    }

    private function findRailwayOperator(?int $reservailCompanyId, Settings $tenant): ?InfRailwayOperator
    {
        if (! $reservailCompanyId) {
            return null;
        }
        $operator = InfRailwayOperator::where('reservail_company_id', $reservailCompanyId)->first();
        if (! $operator) {
            Log::warning("Reservail: no InfRailwayOperator mapped for company_id={$reservailCompanyId}. Run Stammdaten-Sync first.");
        }

        return $operator;
    }

    private function createTrainPathsFromDates(
        InfTrainPathOrder $order,
        array $detail,
        ?InfLine $line,
        ?InfRailwayOperator $operator
    ): void {
        // Neue Struktur: trassen-Array mit je einem Datum und Trip-Details
        if (! empty($detail['trassen'])) {
            // Trassen nach (train_number, dep, arr) gruppieren → ein InfTrainPath pro Slot.
            // Jede Trasse trägt ihre eigenen Stops (stops[]) – damit können Hin- und
            // Rückfahrt in einer Bestellung vollständig unterschiedliche Halte haben.
            $trainGroups = [];
            foreach ($detail['trassen'] as $trasse) {
                $key = implode('|', [
                    $trasse['train_number'] ?? 0,
                    $trasse['departure_location_id'] ?? 0,
                    $trasse['arrival_location_id'] ?? 0,
                ]);
                $trainGroups[$key][] = $trasse;
            }

            foreach ($trainGroups as $groupTrassen) {
                $first = $groupTrassen[0];
                $trasseStops = $first['stops'] ?? []; // per Trasse, korrekte Richtung

                $trainPath = InfTrainPath::create([
                    'line_id' => $line?->id,
                    'railway_operator_id' => $operator?->id,
                    'order_id' => $order->id,
                    'train_number' => (int) ($first['train_number'] ?? 0),
                    'train_type' => $first['train_type'] ?? InfTrainPath::TYPE_PASSENGER,
                    'status' => InfTrainPath::STATUS_DRAFT,
                    'notes' => 'Importiert aus Reservail.',
                ]);

                foreach ($groupTrassen as $trasse) {
                    $trainPath->operatingDays()->create(['operating_date' => $trasse['operation_date']]);
                }

                if (! empty($trasseStops)) {
                    $this->createStopsForTrainPath($trainPath, $trasseStops);
                } else {
                    // Fallback: nur Start/Ziel aus Trasse
                    $depEl = $this->findElementByReservailId($first['departure_location_id'] ?? null);
                    $arrEl = $this->findElementByReservailId($first['arrival_location_id'] ?? null);
                    if ($depEl) {
                        $trainPath->stops()->create([
                            'element_id' => $depEl->id,
                            'sort_order' => 1,
                            'departure_time' => $first['departure_time'] ?? null,
                        ]);
                    }
                    if ($arrEl) {
                        $trainPath->stops()->create([
                            'element_id' => $arrEl->id,
                            'sort_order' => 99,
                            'arrival_time' => $first['arrival_time'] ?? null,
                        ]);
                    }
                }

                app(InfTravelTimeValidationService::class)->validateAndFlag($trainPath);
            }

            return;
        }

        // Legacy-Struktur: operation_dates + einzelne dep/arr
        $dates = $detail['operation_dates'] ?? [];
        $validDates = array_values(array_filter($dates));
        if (empty($validDates)) {
            return;
        }

        $trainPath = InfTrainPath::create([
            'line_id' => $line?->id,
            'railway_operator_id' => $operator?->id,
            'order_id' => $order->id,
            'train_number' => (int) ($detail['train_number'] ?? 0),
            'train_type' => $detail['train_type'] ?? InfTrainPath::TYPE_PASSENGER,
            'status' => InfTrainPath::STATUS_REQUESTED,
            'notes' => 'Importiert aus Reservail.',
        ]);

        foreach ($validDates as $date) {
            $trainPath->operatingDays()->create(['operating_date' => $date]);
        }

        if (! empty($orderStops)) {
            $this->createStopsForTrainPath($trainPath, $orderStops);
        } else {
            $departureElement = $this->findElementByReservailId($detail['departure_location_id'] ?? null);
            $arrivalElement = $this->findElementByReservailId($detail['arrival_location_id'] ?? null);

            if ($departureElement) {
                $trainPath->stops()->create([
                    'element_id' => $departureElement->id,
                    'sort_order' => 1,
                    'departure_time' => $detail['departure_time'] ?? null,
                ]);
            }
            if ($arrivalElement) {
                $trainPath->stops()->create([
                    'element_id' => $arrivalElement->id,
                    'sort_order' => 99,
                    'arrival_time' => $detail['arrival_time'] ?? null,
                ]);
            }
        }

        app(InfTravelTimeValidationService::class)->validateAndFlag($trainPath);
    }

    private function createStopsForTrainPath(InfTrainPath $trainPath, array $stops): void
    {
        foreach ($stops as $stop) {
            $element = InfElement::where('reservail_location_id', (int) $stop['route_location_id'])->first();
            if (! $element) {
                continue;
            }

            $stopTypeId = null;
            if (! empty($stop['stop_type_railsky_id'])) {
                $stopTypeId = (int) $stop['stop_type_railsky_id'];
            }

            $trainPath->stops()->create([
                'element_id' => $element->id,
                'sort_order' => (int) $stop['sort_order'],
                'arrival_time' => $stop['arrival_time'] ?: null,
                'departure_time' => $stop['departure_time'] ?: null,
                'stop_type_id' => $stopTypeId,
                'bemerkung' => $stop['bemerkung'] ?: null,
            ]);
        }
    }

    private function findElementByReservailId(?int $locationId): ?InfElement
    {
        if (! $locationId) {
            return null;
        }

        return InfElement::where('reservail_location_id', $locationId)->first();
    }

    private function buildNotesFromDetail(array $detail): string
    {
        $parts = [];

        // Neue Struktur: Trassen mit per-Trasse-Daten
        if (! empty($detail['trassen'])) {
            $trainNumbers = array_unique(array_filter(array_column($detail['trassen'], 'train_number')));
            if (! empty($trainNumbers)) {
                $parts[] = 'Züge: '.implode(', ', $trainNumbers);
            }

            $deps = array_unique(array_filter(array_column($detail['trassen'], 'departure')));
            $arrs = array_unique(array_filter(array_column($detail['trassen'], 'arrival')));
            if (count($deps) === 1 && count($arrs) === 1) {
                $parts[] = 'Von: '.$deps[0];
                $parts[] = 'Nach: '.$arrs[0];
            } elseif (! empty($deps)) {
                $parts[] = 'Von: '.implode(', ', $deps);
                $parts[] = 'Nach: '.implode(', ', $arrs);
            }

            return implode(' | ', $parts);
        }

        // Legacy-Struktur
        if (! empty($detail['train_number'])) {
            $parts[] = 'Zug: '.$detail['train_number'];
        }
        if (! empty($detail['departure'])) {
            $parts[] = 'Von: '.$detail['departure'];
        }
        if (! empty($detail['arrival'])) {
            $parts[] = 'Nach: '.$detail['arrival'];
        }
        if (! empty($detail['departure_time'])) {
            $parts[] = 'Abfahrt: '.$detail['departure_time'];
        }
        if (! empty($detail['arrival_time'])) {
            $parts[] = 'Ankunft: '.$detail['arrival_time'];
        }

        return implode(' | ', $parts);
    }

    private function getReservailConfig(?Settings $tenant): ?array
    {
        if (! $tenant) {
            $tenant = Settings::current();
        }
        $settings = $tenant?->reservail_settings ?? [];

        if (empty($settings['url']) || empty($settings['api_token'])) {
            return null;
        }

        return $settings;
    }
}
