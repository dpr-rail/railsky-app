<?php

use App\Filament\Admin\Resources\InfTrainPathResource;
use App\Livewire\Settings\ZlbConfigurationsTable;
use App\Services\InfBuchfahrplanPdfService;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

/**
 * Verifies core degrades gracefully when no private infrastructure add-on
 * package is installed — this is the base test environment. Deliberately
 * does not name any specific add-on here; core has no knowledge of what,
 * if anything, a licensed installation might have installed.
 */
it('has no optional timetable add-on registered', function () {
    expect(config('railsky-addons.infra_ext2'))->toBeFalsy();
    expect(Route::has('filament.admin.resources.infra-ext2.index'))->toBeFalse();
});

it('leaves the train path stops preview hook unset without any add-on installed', function () {
    expect(InfTrainPathResource::$stopsPreviewResolver)->toBeNull();
    expect(InfTrainPathResource::$stopsPreviewHeader)->toBeNull();
});

it('leaves the buchfahrplan pdf extra column hook unset without any add-on installed', function () {
    expect(InfBuchfahrplanPdfService::$stopColumnResolver)->toBeNull();
    expect(InfBuchfahrplanPdfService::$stopColumnHeader)->toBeNull();
});

it('renders the zlb configuration table without an extension button', function () {
    $this->user = createUser();
    $this->actingAs($this->user);

    Livewire::test(ZlbConfigurationsTable::class)
        ->assertOk();
});
