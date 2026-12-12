<?php

use App\Models\InfChangeFeeRule;
use App\Models\InfElement;
use App\Models\InfElementType;
use App\Models\InfElementTypeAttribute;
use App\Models\InfRailwayOperator;
use App\Models\InfServiceOrder;
use App\Models\InfTariff;
use App\Models\Settings;
use App\Services\Pricing\TariffService;
use App\Services\ReservailSyncService;
use App\Services\ServiceOrderService;
use Illuminate\Support\Facades\Http;
use Tests\Support\TimetableFixtures as Fx;

function stablingTrack(string $code = 'AG1', ?int $capacity = null): InfElement
{
    $line = Fx::line();
    $type = InfElementType::where('code', 'stabling_track')->firstOrFail();
    $element = Fx::element($line, $type, 2.0, $code, 'Abstellgleis '.$code, ['reservail_service_id' => 77, 'km_to' => 2.3]);

    if ($capacity) {
        $attr = InfElementTypeAttribute::where('element_type_id', $type->id)->where('attribute_code', 'capacity_vehicles')->first();
        $element->attributeValues()->create(['attribute_id' => $attr->id, 'value_integer' => $capacity]);
    }

    return $element;
}

function dayTariff(InfElement $element, float $price = 20.0): InfTariff
{
    $tariff = InfTariff::create(['subject' => 'service', 'name' => 'Abstellung', 'service_kind' => 'stabling', 'valid_from' => '2026-01-01', 'tax_rate' => 19]);
    $tariff->components()->create(['name' => 'Tagesentgelt', 'basis' => 'per_time_unit', 'time_unit' => 'day', 'time_rounding' => 'ceil', 'unit_price' => $price]);

    return $tariff;
}

function pendingPayload(array $overrides = []): array
{
    return $overrides + [
        'id' => 12, 'facility_id' => 77, 'facility_railsky_id' => null, 'company_id' => 3, 'status' => 'bestellt',
        'from_dt' => '2026-12-01 10:00:00', 'to_dt' => '2026-12-03 12:00:00', 'vehicles' => 1, 'created_at' => '2026-11-20 09:00:00',
    ];
}

beforeEach(function () {
    Fx::enableTimetable();
    Settings::current()->update(['reservail_settings' => ['url' => 'https://reservail.test', 'api_token' => 'planner', 'admin_token' => 'admin', 'webhook_secret' => 's']]);
});

it('imports a service order from the pull endpoint, prices it and locks it in Reservail', function () {
    Http::fake(['reservail.test/api/set_service_status.php*' => Http::response(['success' => true])]);
    $element = stablingTrack();
    dayTariff($element);
    $operator = InfRailwayOperator::create(['name' => 'EVU X', 'reservail_company_id' => 3]);

    $result = app(ReservailSyncService::class)->processServiceOrderFromPull(pendingPayload(), Settings::current());

    expect($result)->toBe('imported');
    $order = InfServiceOrder::firstOrFail();
    expect($order->element_id)->toBe($element->id)
        ->and($order->railway_operator_id)->toBe($operator->id)
        ->and($order->status)->toBe('open')
        ->and($order->reservail_source)->toBeTrue()
        ->and($order->order_number)->toStartWith('SO-'.now()->format('Y'));

    // 50 h => 3 started days x 20 = 60 net, 19 % tax
    $net = (float) $order->currentCharges()->sum('amount');
    expect($net)->toBe(60.0);

    Http::assertSent(fn ($r) => str_contains($r->url(), 'set_service_status.php') && $r['status'] === 'bearbeitet' && $r['service_order_id'] === 12);
});

it('imports each order only once', function () {
    Http::fake(['*' => Http::response(['success' => true])]);
    stablingTrack();
    $sync = app(ReservailSyncService::class);

    $sync->processServiceOrderFromPull(pendingPayload(), Settings::current());
    $second = $sync->processServiceOrderFromPull(pendingPayload(['status' => 'bearbeitet']), Settings::current());

    expect(InfServiceOrder::count())->toBe(1)->and($second)->toBe('skipped');
});

it('cancels the Railsky order when the customer cancels in Reservail', function () {
    Http::fake(['*' => Http::response(['success' => true])]);
    stablingTrack();
    $sync = app(ReservailSyncService::class);
    $sync->processServiceOrderFromPull(pendingPayload(), Settings::current());

    $result = $sync->processServiceOrderFromPull(pendingPayload(['status' => 'storniert_besteller']), Settings::current());

    expect($result)->toBe('cancelled')->and(InfServiceOrder::first()->status)->toBe('cancelled');
});

it('pushes an offer with the price positions to Reservail', function () {
    Http::fake(['*' => Http::response(['success' => true])]);
    stablingTrack();
    dayTariff(InfElement::first());
    app(ReservailSyncService::class)->processServiceOrderFromPull(pendingPayload(), Settings::current());

    InfServiceOrder::first()->update(['status' => InfServiceOrder::STATUS_OFFERED]);

    Http::assertSent(fn ($r) => str_contains($r->url(), 'set_service_status.php') && $r['status'] === 'angeboten'
        && count($r['charges']) === 1 && $r['charges'][0]['amount'] === 60.0);
});

it('flags a capacity conflict with confirmed overlapping orders', function () {
    Http::fake(['*' => Http::response(['success' => true])]);
    $element = stablingTrack('AG2', 1);
    $first = InfServiceOrder::create(['element_id' => $element->id, 'from_dt' => '2026-12-01 08:00', 'to_dt' => '2026-12-02 08:00', 'status' => 'confirmed', 'vehicles' => 1]);
    $second = InfServiceOrder::create(['element_id' => $element->id, 'from_dt' => '2026-12-01 20:00', 'to_dt' => '2026-12-02 20:00', 'status' => 'open', 'vehicles' => 1]);

    expect(app(ServiceOrderService::class)->checkConflicts($second))->toBeTrue()
        ->and($second->fresh()->has_conflict)->toBeTrue()
        ->and($second->fresh()->conflict_note)->toContain('1');

    $free = InfServiceOrder::create(['element_id' => $element->id, 'from_dt' => '2026-12-05 08:00', 'to_dt' => '2026-12-06 08:00', 'status' => 'open', 'vehicles' => 1]);
    expect(app(ServiceOrderService::class)->checkConflicts($free))->toBeFalse();
});

it('keeps price versions as history and keeps manual positions on recalculation', function () {
    $element = stablingTrack();
    dayTariff($element);
    $order = InfServiceOrder::create(['element_id' => $element->id, 'from_dt' => '2026-12-01 10:00', 'to_dt' => '2026-12-02 10:00', 'status' => 'open']);
    $tariffs = app(TariffService::class);

    $tariffs->snapshot($order, $tariffs->priceServiceOrder($order));
    $tariffs->addManualCharge($order, 'Kulanz', -5.0, 'Goodwill');
    $tariffs->snapshot($order, $tariffs->priceServiceOrder($order));

    // history: v1 (charge + manual) and v2 (charge + carried-over manual position)
    expect($order->charges()->count())->toBe(4);
    expect($order->currentCharges()->count())->toBe(2)
        ->and((float) $order->currentCharges()->sum('amount'))->toBe(15.0);
});

it('books the cancellation fee by lead time and waives it for infrastructure causes', function () {
    Http::fake(['*' => Http::response(['success' => true])]);
    $element = stablingTrack();
    dayTariff($element, 100.0);
    InfChangeFeeRule::create(['subject' => 'service', 'name' => '<48h', 'action' => 'cancel', 'lead_time_from_hours' => 0, 'lead_time_to_hours' => 48, 'fee_type' => 'percent_of_order', 'value' => 50]);

    $order = InfServiceOrder::create(['element_id' => $element->id, 'from_dt' => now()->addHours(10), 'to_dt' => now()->addHours(20), 'status' => 'open']);
    $tariffs = app(TariffService::class);
    $tariffs->snapshot($order, $tariffs->priceServiceOrder($order));

    $fee = app(ServiceOrderService::class)->cancel($order, 'customer');

    expect($fee['fee'])->toBe(50.0)
        ->and($order->fresh()->status)->toBe('cancelled')
        ->and((float) $order->charges()->where('type', 'fee')->sum('amount'))->toBe(50.0);

    $other = InfServiceOrder::create(['element_id' => $element->id, 'from_dt' => now()->addHours(10), 'to_dt' => now()->addHours(20), 'status' => 'open']);
    $tariffs->snapshot($other, $tariffs->priceServiceOrder($other));
    expect(app(ServiceOrderService::class)->cancel($other, 'infrastructure_manager')['fee'])->toBe(0.0);
});
