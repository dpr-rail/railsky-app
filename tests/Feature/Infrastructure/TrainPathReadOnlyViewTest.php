<?php

use App\Filament\Admin\Resources\InfTrainPathOrderResource;
use App\Filament\Admin\Resources\InfTrainPathResource;
use App\Filament\Admin\Resources\InfTrainPathResource\Pages\EditInfTrainPath;
use App\Filament\Admin\Resources\InfTrainPathResource\Pages\ViewInfTrainPath;
use App\Livewire\OrderTrassen;
use App\Models\InfTrainPathOrder;
use App\Models\InfZuglaufmeldungType;
use Livewire\Livewire;
use Tests\Support\TimetableFixtures as Fx;

/**
 * Once the parent order is confirmed, rejected or cancelled, its train paths can no longer be edited. Instead
 * of a dead end there is a read-only view page (same form, disabled), reachable from the order's train path list.
 */
beforeEach(function () {
    Fx::enableTimetable();
    $this->admin = Fx::admin();
});

function orderWithPath(string $status): array
{
    $line = Fx::line();
    $a = Fx::element($line, 'operational_point', 1.0, 'VA', 'Bf Anfang');
    $b = Fx::element($line, 'operational_point', 6.0, 'VB', 'Bf Ende');
    $order = Fx::order($line, $status);
    $path = Fx::trainPath($line, ['order_id' => $order->id, 'train_number' => '55001'], ['2026-11-04', '2026-11-02']);

    $zlm = InfZuglaufmeldungType::create(['code' => 'ZLM 9', 'label' => 'Zuglaufmeldung 9']);
    Fx::stop($path, $a, 1, ['departure_time' => '07:30:00', 'platform' => '2', 'bemerkung' => 'Vorsicht', 'zuglaufmeldung_type_id' => $zlm->id]);
    Fx::stop($path, $b, 2, ['arrival_time' => '07:48:00']);

    return [$path, $order, $a, $b];
}

const LOCKED = [InfTrainPathOrder::STATUS_CONFIRMED, InfTrainPathOrder::STATUS_REJECTED, InfTrainPathOrder::STATUS_CANCELLED];

// ── shared form data ─────────────────────────────────────────────────────────

it('builds the form data of a train path: operating days and stops as JSON, route fields from the stops', function () {
    [$path, , $a, $b] = orderWithPath(InfTrainPathOrder::STATUS_OPEN);

    $data = InfTrainPathResource::hydrateFormDataFromRecord($path, ['train_number' => '55001']);

    expect($data['train_number'])->toBe('55001')                                         // existing form data is kept
        ->and(json_decode($data['operating_dates'], true))->toBe(['2026-11-02', '2026-11-04']) // sorted
        ->and($data['from_station_id'])->toBe((string) $a->id)
        ->and($data['to_station_id'])->toBe((string) $b->id)
        ->and($data['initial_departure_time'])->toBe('07:30');

    $stops = json_decode($data['stops_json'], true);
    expect($stops)->toHaveCount(2)
        ->and($stops[0])->toMatchArray(['element_id' => (string) $a->id, 'departure_time' => '07:30', 'arrival_time' => '', 'platform' => '2', 'bemerkung' => 'Vorsicht', 'zlm_text' => 'ZLM 9', 'sort_order' => 1])
        ->and($stops[1])->toMatchArray(['element_id' => (string) $b->id, 'arrival_time' => '07:48', 'departure_time' => '']);
});

it('leaves the route fields out for a train path without stops', function () {
    $line = Fx::line();
    $path = Fx::trainPath($line);

    $data = InfTrainPathResource::hydrateFormDataFromRecord($path, []);

    expect($data)->toHaveKeys(['operating_dates', 'stops_json'])
        ->and(json_decode($data['stops_json'], true))->toBe([])
        ->and(json_decode($data['operating_dates'], true))->toBe([])
        ->and($data)->not->toHaveKeys(['from_station_id', 'to_station_id', 'initial_departure_time']);
});

it('has a view page route next to edit', function () {
    expect(InfTrainPathResource::getUrl('view', ['record' => 7]))->toEndWith('/7')
        ->and(InfTrainPathResource::getUrl('edit', ['record' => 7]))->toEndWith('/7/edit');
});

// ── the view page ────────────────────────────────────────────────────────────

it('shows a locked train path read-only', function (string $status) {
    [$path] = orderWithPath($status);

    $page = Livewire::actingAs($this->admin)->test(ViewInfTrainPath::class, ['record' => $path->getKey()])
        ->assertSuccessful()
        ->assertFormSet(['train_number' => '55001']);

    // the calendar and the stops table are handed the form's disabled state
    $page->assertSeeHtml('true)" x-init="init()"');
})->with(LOCKED);

it('offers "back to order" only for a train path that belongs to an order', function () {
    [$withOrder] = orderWithPath(InfTrainPathOrder::STATUS_CONFIRMED);
    $without = Fx::trainPath(Fx::line());

    Livewire::actingAs($this->admin)->test(ViewInfTrainPath::class, ['record' => $withOrder->getKey()])->assertActionVisible('back_to_order');
    Livewire::actingAs($this->admin)->test(ViewInfTrainPath::class, ['record' => $without->getKey()])->assertActionHidden('back_to_order');
});

it('links "back to order" to the order', function () {
    [$path, $order] = orderWithPath(InfTrainPathOrder::STATUS_CONFIRMED);

    Livewire::actingAs($this->admin)->test(ViewInfTrainPath::class, ['record' => $path->getKey()])
        ->assertActionHasUrl('back_to_order', InfTrainPathOrderResource::getUrl('edit', ['record' => $order->id]));
});

it('hides the edit button while the order is locked, and shows it while it is not', function (string $status, bool $editable) {
    [$path] = orderWithPath($status);
    $page = Livewire::actingAs($this->admin)->test(ViewInfTrainPath::class, ['record' => $path->getKey()]);

    $editable ? $page->assertActionVisible('edit') : $page->assertActionHidden('edit');
})->with([
    'open' => [InfTrainPathOrder::STATUS_OPEN, true],
    'offered' => [InfTrainPathOrder::STATUS_OFFERED, true],
    'partially confirmed' => [InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED, true],
    'confirmed' => [InfTrainPathOrder::STATUS_CONFIRMED, false],
    'rejected' => [InfTrainPathOrder::STATUS_REJECTED, false],
    'cancelled' => [InfTrainPathOrder::STATUS_CANCELLED, false],
]);

it('allows editing a train path that has no order at all', function () {
    $path = Fx::trainPath(Fx::line());

    Livewire::actingAs($this->admin)->test(ViewInfTrainPath::class, ['record' => $path->getKey()])->assertActionVisible('edit');
});

// ── the edit page redirects ──────────────────────────────────────────────────

it('sends a locked train path from the edit page to the view page', function (string $status) {
    [$path] = orderWithPath($status);

    Livewire::actingAs($this->admin)->test(EditInfTrainPath::class, ['record' => $path->getKey()])
        ->assertRedirect(InfTrainPathResource::getUrl('view', ['record' => $path->id]));
})->with(LOCKED);

it('keeps the edit page for a train path of an open order', function () {
    [$path] = orderWithPath(InfTrainPathOrder::STATUS_OPEN);

    Livewire::actingAs($this->admin)->test(EditInfTrainPath::class, ['record' => $path->getKey()])
        ->assertSuccessful()->assertNoRedirect();
});

// ── the order's train path list ──────────────────────────────────────────────

it('links to the edit page while the order is open and to the view page once it is locked', function (string $status, bool $locked, string $mode) {
    [$path, $order] = orderWithPath($status);

    $page = Livewire::test(OrderTrassen::class, ['orderId' => $order->id])->call('setView', $mode);

    $edit = InfTrainPathResource::getUrl('edit', ['record' => $path->id]);
    $view = InfTrainPathResource::getUrl('view', ['record' => $path->id]);

    if ($locked) {
        $page->assertSeeHtml('href="'.$view.'"')->assertDontSeeHtml('href="'.$edit.'"');
    } else {
        $page->assertSeeHtml('href="'.$edit.'"')->assertDontSeeHtml('href="'.$view.'"');
    }
})->with([
    'open, grouped' => [InfTrainPathOrder::STATUS_OPEN, false, 'grouped'],
    'open, flat' => [InfTrainPathOrder::STATUS_OPEN, false, 'flat'],
    'confirmed, grouped' => [InfTrainPathOrder::STATUS_CONFIRMED, true, 'grouped'],
    'confirmed, flat' => [InfTrainPathOrder::STATUS_CONFIRMED, true, 'flat'],
    'cancelled, grouped' => [InfTrainPathOrder::STATUS_CANCELLED, true, 'grouped'],
]);
