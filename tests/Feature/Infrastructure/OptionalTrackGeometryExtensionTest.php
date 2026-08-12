<?php

use App\Models\InfDefect;
use App\Models\InstalledModule;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Verifies core degrades gracefully when no private infrastructure add-on
 * package is installed — this is the base test environment. Deliberately
 * does not name any specific add-on here; core has no knowledge of what,
 * if anything, a licensed installation might have installed.
 */
it('has no optional track geometry add-on registered', function () {
    expect(Route::has('filament.admin.resources.infra-ext3.index'))->toBeFalse();
    expect(Route::has('filament.admin.resources.infra-ext3-import.index'))->toBeFalse();
    expect(InstalledModule::where('code', 'infra_ext3')->exists())->toBeFalse();
});

it('has no glm reference left on the infrastructure defect model without an add-on installed', function () {
    $defect = new InfDefect;

    expect(method_exists($defect, 'glmMeasurement'))->toBeFalse();
    expect($defect->getFillable())->not->toContain('glm_measurement_id');

    // The 6 km-range columns stay in core as inert, always-null reserved
    // columns (see docs/extension-points.md) — schema itself is untouched.
    expect(Schema::hasColumn('inf_defects', 'sensor_code'))->toBeTrue();
    expect(Schema::hasColumn('inf_defects', 'glm_measurement_id'))->toBeFalse();
});
