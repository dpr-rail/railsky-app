<?php

use App\Filament\Admin\Pages\PriceSheetPage;
use App\Filament\Admin\Pages\SettingsPage;
use App\Filament\Admin\Resources\InfChangeFeeRuleResource\Pages as FeePages;
use App\Filament\Admin\Resources\InfDiscountResource\Pages as DiscountPages;
use App\Filament\Admin\Resources\InfIntegrationClientResource\Pages as ClientPages;
use App\Filament\Admin\Resources\InfServiceOrderResource\Pages as OrderPages;
use App\Filament\Admin\Resources\InfTariffResource;
use App\Filament\Admin\Resources\InfTariffResource\Pages as TariffPages;
use App\Livewire\Settings\InfDistanceMatrix;
use App\Livewire\Settings\InfTariffsTable;
use App\Models\InfChangeFeeRule;
use App\Models\InfDiscount;
use App\Models\InfDistanceTableRow;
use App\Models\InfElementType;
use App\Models\InfIntegrationClient;
use App\Models\InfServiceOrder;
use App\Models\InfTariff;
use App\Models\InstalledModule;
use App\Services\ModuleAccessService;
use Livewire\Livewire;
use Tests\Support\TimetableFixtures as Fx;

beforeEach(function () {
    Fx::enableTimetable();
    $this->actingAs(Fx::admin());
});

it('renders every pricing list page', function (string $page) {
    Livewire::test($page)->assertSuccessful();
})->with([
    TariffPages\ListInfTariffs::class,
    DiscountPages\ListInfDiscounts::class,
    FeePages\ListInfChangeFeeRules::class,
    ClientPages\ListInfIntegrationClients::class,
    OrderPages\ListInfServiceOrders::class,
]);

it('creates a tariff with components, tiers and a night window', function () {
    Livewire::test(TariffPages\CreateInfTariff::class)
        ->fillForm([
            'subject' => 'service', 'name' => 'Abstellung', 'service_kind' => 'stabling', 'valid_from' => '2026-01-01', 'tax_rate' => 19, 'currency' => 'EUR',
            'components' => [[
                'name' => 'Tag', 'basis' => 'per_time_unit', 'time_unit' => 'day', 'time_rounding' => 'ceil', 'unit_price' => 20,
                'tiers' => [['from' => 0, 'to' => 3, 'unit_price' => 20], ['from' => 3, 'unit_price' => 15]],
                'conditions' => ['window' => ['from' => '22:00', 'to' => '06:00']],
            ]],
        ])->call('create')->assertHasNoFormErrors();

    $tariff = InfTariff::firstOrFail();
    $component = $tariff->components()->firstOrFail();
    expect($component->basis)->toBe('per_time_unit')
        ->and($component->tiers)->toHaveCount(2)
        ->and($component->conditions['window']['from'])->toBe('22:00')
        ->and($tariff->toRule()['components'][0]['conditions']['window']['to'])->toBe('06:00');
});

it('requires a time unit for time based components', function () {
    Livewire::test(TariffPages\CreateInfTariff::class)
        ->fillForm(['subject' => 'service', 'name' => 'X', 'valid_from' => '2026-01-01', 'tax_rate' => 19, 'currency' => 'EUR',
            'components' => [['name' => 'Tag', 'basis' => 'per_time_unit', 'unit_price' => 1]]])
        ->call('create')->assertHasFormErrors();
});

it('creates a discount and a change fee rule', function () {
    Livewire::test(DiscountPages\CreateInfDiscount::class)
        ->fillForm(['name' => 'Sommer', 'code' => 'SOMMER', 'kind' => 'discount', 'type' => 'percent', 'value' => 10, 'scope' => 'all', 'stackable' => true, 'is_active' => true])
        ->call('create')->assertHasNoFormErrors();
    expect(InfDiscount::where('code', 'SOMMER')->exists())->toBeTrue();

    Livewire::test(FeePages\CreateInfChangeFeeRule::class)
        ->fillForm(['name' => 'Storno', 'subject' => 'service', 'action' => 'cancel', 'lead_time_from_hours' => 0, 'lead_time_to_hours' => 24, 'fee_type' => 'percent_of_order', 'value' => 100])
        ->call('create')->assertHasNoFormErrors();
    expect(InfChangeFeeRule::count())->toBe(1);
});

it('issues an integration token whose plain value is never stored', function () {
    Livewire::test(ClientPages\CreateInfIntegrationClient::class)
        ->fillForm(['name' => 'Gleissensoren', 'abilities' => ['occupancy:write'], 'is_active' => true])
        ->call('create')->assertHasNoFormErrors();

    $client = InfIntegrationClient::firstOrFail();
    expect($client->token_hash)->toHaveLength(64)->and($client->token_prefix)->toStartWith('rsk_')->and($client->can('occupancy:write'))->toBeTrue();
});

it('creates a service order manually and prices it', function () {
    $line = Fx::line();
    $type = InfElementType::where('code', 'stabling_track')->firstOrFail();
    $element = Fx::element($line, $type, 1.0, 'AG9', 'Abstellgleis 9');
    $tariff = InfTariff::create(['subject' => 'service', 'name' => 'A', 'service_kind' => 'stabling', 'valid_from' => '2026-01-01', 'tax_rate' => 0]);
    $tariff->components()->create(['name' => 'Pauschale', 'basis' => 'per_order', 'unit_price' => 12]);

    Livewire::test(OrderPages\CreateInfServiceOrder::class)
        ->fillForm(['element_id' => $element->id, 'from_dt' => '2026-12-01 10:00', 'to_dt' => '2026-12-02 10:00', 'status' => 'open'])
        ->call('create')->assertHasNoFormErrors();

    $order = InfServiceOrder::firstOrFail();
    expect((float) $order->currentCharges()->sum('amount'))->toBe(12.0);

    Livewire::test(OrderPages\EditInfServiceOrder::class, ['record' => $order->id])
        ->assertSuccessful()
        ->callAction('offer')
        ->assertHasNoActionErrors();
    expect($order->fresh()->status)->toBe('offered');
});

it('renders the price sheet page with a draft preview', function () {
    $tariff = InfTariff::create(['subject' => 'service', 'name' => 'Wasser', 'service_kind' => 'water', 'valid_from' => '2026-01-01', 'tax_rate' => 19]);
    $tariff->components()->create(['name' => 'Je m³', 'basis' => 'per_quantity', 'unit_price' => 3.5]);

    Livewire::test(PriceSheetPage::class)->assertSuccessful()->assertSee('Wasser')->assertSee('3,50');
});

it('edits the distance table of a line as a symmetric matrix', function () {
    $line = Fx::line();
    [$a, $b, $c] = [Fx::element($line, 'operational_point', 0, 'A'), Fx::element($line, 'operational_point', 10, 'B'), Fx::element($line, 'operational_point', 20, 'C')];

    Livewire::test(InfDistanceMatrix::class)
        ->set('lineId', $line->id)
        ->set("matrix.{$a->id}.{$b->id}", '12,5')
        ->set("matrix.{$c->id}.{$a->id}", '30')
        ->call('save')
        ->assertSet("matrix.{$b->id}.{$a->id}", '12.5')
        ->assertSet("matrix.{$a->id}.{$c->id}", '30');

    $rows = InfDistanceTableRow::all();
    expect($rows)->toHaveCount(2)
        ->and((float) $rows->firstWhere('to_element_id', $b->id)->distance_km)->toBe(12.5);
});

it('shows pricing in the infrastructure settings instead of the side menu', function () {
    Livewire::test(SettingsPage::class)
        ->set('activeTab', 'infrastructure')
        ->call('setSection', 'infrastructure', 'entgelte')
        ->assertSeeLivewire(InfTariffsTable::class)
        ->assertSeeLivewire(InfDistanceMatrix::class);

    expect(InfTariffResource::shouldRegisterNavigation())->toBeFalse()
        ->and(PriceSheetPage::shouldRegisterNavigation())->toBeFalse();
});

it('hides the pricing settings section when the timetable feature is disabled', function () {
    InstalledModule::where('code', 'inf_timetable_management')->update(['is_enabled' => false]);
    app(ModuleAccessService::class)->clearCache();

    Livewire::test(SettingsPage::class)
        ->set('activeTab', 'infrastructure')
        ->call('setSection', 'infrastructure', 'entgelte')
        ->assertSet('activeSections.infrastructure', 'streckennetz')
        ->assertDontSeeLivewire(InfTariffsTable::class);
});
