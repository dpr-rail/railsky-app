<?php

use App\Filament\Admin\Resources\InfElementTypeResource\Pages\CreateInfElementType;
use App\Filament\Admin\Resources\InfElementTypeResource\Pages\EditInfElementType;
use App\Filament\Admin\Resources\InfElementTypeResource\Pages\ListInfElementTypes;
use App\Models\InfElementType;
use Database\Seeders\InfBuVneElementTypeSeeder;
use Database\Seeders\InfElementTypeSeeder;
use Livewire\Livewire;
use Tests\Support\TimetableFixtures as Fx;

/**
 * Per element type: show_code / show_name switch whether the code / name is printed in the VzG and the
 * Buchfahrplan. The reference data seeders (run for every test via TestCase::$seeder) set sensible
 * defaults, e.g. Lf signs only carry a technical code, so neither is printed.
 */
it('defaults new element types to printing both code and name', function () {
    $type = InfElementType::create(['code' => 'custom_x', 'name_de' => 'Eigener Typ']);

    expect($type->fresh()->show_code)->toBeTrue()->and($type->fresh()->show_name)->toBeTrue();
});

it('stores the flags as booleans and can switch them off', function () {
    $type = InfElementType::create(['code' => 'custom_y', 'name_de' => 'Typ Y', 'show_code' => false, 'show_name' => false])->fresh();

    expect($type->show_code)->toBeFalse()->toBeBool()
        ->and($type->show_name)->toBeFalse()->toBeBool();

    $type->update(['show_code' => true]);
    expect($type->fresh()->show_code)->toBeTrue()->and($type->fresh()->show_name)->toBeFalse();
});

it('seeds the structural types as hidden: no row, no code, no name in the VzG', function (string $code) {
    $type = InfElementType::where('code', $code)->firstOrFail();

    expect($type->show_in_vzg)->toBeFalse()
        ->and($type->show_code)->toBeFalse()
        ->and($type->show_name)->toBeFalse();
})->with(['switch', 'whistle_board', 'bridge', 'gradient_change', 'curve_start', 'curve_end', 'transition_curve_start', 'transition_curve_end', 'vertical_curve_start', 'vertical_curve_end']);

it('keeps the flags on for the types that carry a real name', function (string $code) {
    $type = InfElementType::where('code', $code)->firstOrFail();

    expect($type->show_code)->toBeTrue()->and($type->show_name)->toBeTrue();
})->with(['operational_point', 'level_crossing', 'track', 'platform', 'buffer_stop']);

it('seeds the Lf signs for the BÜ Ne: visible in the VzG, but without code and name', function (string $code) {
    // present only because ReferenceDataSeeder runs InfBuVneElementTypeSeeder
    $type = InfElementType::where('code', $code)->firstOrFail();

    expect($type->show_in_vzg)->toBeTrue()
        ->and($type->show_code)->toBeFalse()
        ->and($type->show_name)->toBeFalse();
})->with(['lf6_sign', 'lf7_sign', 'lf7_bue_sign']);

it('leaves the other BÜ Ne types with their default display', function (string $code) {
    $type = InfElementType::where('code', $code)->firstOrFail();

    expect($type->show_code)->toBeTrue()->and($type->show_name)->toBeTrue();
})->with(['warning_beacon', 'andrew_cross']);

it('can run the seeders again without changing the result', function () {
    $before = InfElementType::whereIn('code', ['bridge', 'lf7_sign', 'operational_point'])->orderBy('code')->get(['code', 'show_in_vzg', 'show_code', 'show_name'])->toArray();

    $this->seed(InfElementTypeSeeder::class);
    $this->seed(InfBuVneElementTypeSeeder::class);

    $after = InfElementType::whereIn('code', ['bridge', 'lf7_sign', 'operational_point'])->orderBy('code')->get(['code', 'show_in_vzg', 'show_code', 'show_name'])->toArray();
    expect($after)->toBe($before);
});

describe('admin form', function () {
    beforeEach(function () {
        Fx::enableTimetable();
        $this->admin = Fx::admin();
    });

    it('offers both switches, on by default for a new type', function () {
        Livewire::actingAs($this->admin)->test(CreateInfElementType::class)
            ->assertFormFieldExists('show_code')->assertFormFieldExists('show_name')
            ->assertFormSet(['show_code' => true, 'show_name' => true]);
    });

    it('shows the current values and saves a change', function () {
        $type = InfElementType::create(['code' => 'custom_z', 'name_de' => 'Typ Z']);

        Livewire::actingAs($this->admin)->test(EditInfElementType::class, ['record' => $type->getKey()])
            ->assertFormSet(['show_code' => true, 'show_name' => true])
            ->fillForm(['show_code' => false, 'show_name' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($type->fresh()->show_code)->toBeFalse()->and($type->fresh()->show_name)->toBeFalse();
    });

    it('lists the switches as optional table columns', function () {
        Livewire::actingAs($this->admin)->test(ListInfElementTypes::class)
            ->assertTableColumnExists('show_code')->assertTableColumnExists('show_name');
    });
});
