<?php

use App\Models\InfElement;
use App\Models\InfElementType;
use Tests\Support\TimetableFixtures as Fx;

it('seeds the service facility element types', function (string $code, string $kind) {
    $type = InfElementType::where('code', $code)->firstOrFail();

    expect($type->is_service_facility)->toBeTrue()
        ->and($type->service_kind)->toBe($kind);
})->with([
    ['stabling_track', 'stabling'],
    ['power_hydrant', 'power'],
    ['water_stand', 'water'],
    ['disposal_facility', 'disposal'],
]);

it('inherits the service facility flag from the element type', function () {
    Fx::enableTimetable();
    $line = Fx::line();
    $type = InfElementType::where('code', 'power_hydrant')->firstOrFail();

    $element = InfElement::create(['line_id' => $line->id, 'element_type_id' => $type->id, 'code' => 'EL1', 'name' => 'Elektrant 1', 'km_from' => 1]);

    expect($element->isServiceFacility())->toBeTrue()
        ->and($element->resolvedServiceKind())->toBe('power');
});

it('lets the element override the type default', function () {
    Fx::enableTimetable();
    $line = Fx::line();
    $type = InfElementType::where('code', 'power_hydrant')->firstOrFail();

    $off = InfElement::create(['line_id' => $line->id, 'element_type_id' => $type->id, 'code' => 'EL2', 'name' => 'Aus', 'km_from' => 2, 'is_service_facility' => false]);
    $plainType = InfElementType::where('code', 'track')->firstOrFail();
    $on = InfElement::create(['line_id' => $line->id, 'element_type_id' => $plainType->id, 'code' => 'GL1', 'name' => 'Gleis', 'km_from' => 3, 'is_service_facility' => true, 'service_kind' => 'stabling']);
    $none = InfElement::create(['line_id' => $line->id, 'element_type_id' => $plainType->id, 'code' => 'GL2', 'name' => 'Normal', 'km_from' => 4]);

    expect($off->isServiceFacility())->toBeFalse()
        ->and($on->isServiceFacility())->toBeTrue()
        ->and($on->resolvedServiceKind())->toBe('stabling')
        ->and($none->isServiceFacility())->toBeFalse()
        ->and(InfElement::serviceFacilities()->pluck('code')->all())->toEqual(['GL1']);
});
