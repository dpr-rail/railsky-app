<?php

use App\Models\InfElement;
use App\Models\InfElementType;
use App\Models\InfIntegrationClient;
use Tests\Support\TimetableFixtures as Fx;

function occupancyFacility(array $attributes = []): InfElement
{
    $line = Fx::line();
    $type = InfElementType::where('code', 'stabling_track')->firstOrFail();

    return Fx::element($line, $type, 1.0, 'AG1', 'Abstellgleis 1', $attributes + ['external_ref' => 'sensor-ag1', 'km_to' => 1.25]);
}

it('rejects requests without a valid token', function () {
    $this->postJson('/api/v1/service-facilities/occupancy', ['state' => 'free'])->assertStatus(401);
    $this->postJson('/api/v1/service-facilities/occupancy', ['state' => 'free'], ['Authorization' => 'Bearer nope'])->assertStatus(401);
});

it('rejects tokens without the write ability', function () {
    [, $plain] = InfIntegrationClient::issue('Reader', ['occupancy:read']);

    $this->postJson('/api/v1/service-facilities/occupancy', ['state' => 'free'], ['Authorization' => 'Bearer '.$plain])->assertStatus(403);
});

it('records an occupancy report by external reference and derives the percentage', function () {
    $element = occupancyFacility();
    [, $plain] = InfIntegrationClient::issue('Sensors');

    $this->postJson('/api/v1/service-facilities/occupancy', [
        'external_ref' => 'sensor-ag1', 'state' => 'partial', 'occupied_length_m' => 100, 'measured_at' => now()->subMinute()->toIso8601String(),
    ], ['Authorization' => 'Bearer '.$plain])->assertOk()->assertJsonPath('accepted', 1);

    $element->refresh();
    expect($element->current_occupancy_state)->toBe('partial')
        ->and((float) $element->current_occupied_length_m)->toBe(100.0)
        ->and((float) $element->current_occupied_percent)->toBe(40.0);
});

it('sets zero for free and 100 percent for occupied without values', function () {
    $element = occupancyFacility();
    [, $plain] = InfIntegrationClient::issue('Sensors');
    $h = ['Authorization' => 'Bearer '.$plain];

    $this->postJson('/api/v1/service-facilities/occupancy', ['element_id' => $element->id, 'state' => 'occupied', 'measured_at' => now()->subMinutes(2)->toIso8601String()], $h)->assertOk();
    expect((float) $element->refresh()->current_occupied_percent)->toBe(100.0);

    $this->postJson('/api/v1/service-facilities/occupancy', ['element_id' => $element->id, 'state' => 'free', 'measured_at' => now()->subMinute()->toIso8601String()], $h)->assertOk();
    expect($element->refresh()->current_occupancy_state)->toBe('free')->and((float) $element->current_occupied_length_m)->toBe(0.0);
});

it('does not let an older report overwrite a newer one', function () {
    $element = occupancyFacility();
    [, $plain] = InfIntegrationClient::issue('Sensors');
    $h = ['Authorization' => 'Bearer '.$plain];

    $this->postJson('/api/v1/service-facilities/occupancy', ['element_id' => $element->id, 'state' => 'occupied', 'measured_at' => now()->subMinute()->toIso8601String()], $h)->assertOk();
    $this->postJson('/api/v1/service-facilities/occupancy', ['element_id' => $element->id, 'state' => 'free', 'measured_at' => now()->subHour()->toIso8601String()], $h)->assertOk();

    expect($element->refresh()->current_occupancy_state)->toBe('occupied')
        ->and($element->occupancies()->count())->toBe(2);
});

it('validates state, ranges and future timestamps', function () {
    $element = occupancyFacility();
    [, $plain] = InfIntegrationClient::issue('Sensors');
    $h = ['Authorization' => 'Bearer '.$plain];

    $this->postJson('/api/v1/service-facilities/occupancy', ['element_id' => $element->id, 'state' => 'weird'], $h)->assertStatus(422);
    $this->postJson('/api/v1/service-facilities/occupancy', ['element_id' => $element->id, 'state' => 'partial', 'occupied_percent' => 140], $h)->assertStatus(422);
    $this->postJson('/api/v1/service-facilities/occupancy', ['element_id' => $element->id, 'state' => 'partial'], $h)->assertStatus(422);
    $this->postJson('/api/v1/service-facilities/occupancy', ['element_id' => $element->id, 'state' => 'free', 'measured_at' => now()->addDay()->toIso8601String()], $h)->assertStatus(422);
    $this->postJson('/api/v1/service-facilities/occupancy', ['external_ref' => 'unknown', 'state' => 'free'], $h)->assertStatus(422);
});

it('accepts a batch and reports each result', function () {
    $element = occupancyFacility();
    [, $plain] = InfIntegrationClient::issue('Sensors');

    $response = $this->postJson('/api/v1/service-facilities/occupancy', ['reports' => [
        ['element_id' => $element->id, 'state' => 'free'],
        ['element_id' => 999999, 'state' => 'free'],
    ]], ['Authorization' => 'Bearer '.$plain])->assertOk();

    expect($response->json('accepted'))->toBe(1)->and($response->json('failed'))->toBe(1)
        ->and($response->json('results.1.status'))->toBe('error');
});

it('lists the current occupancy of service facilities for readers', function () {
    $element = occupancyFacility();
    [, $writer] = InfIntegrationClient::issue('Sensors');
    [, $reader] = InfIntegrationClient::issue('Dashboard', ['occupancy:read']);

    $this->postJson('/api/v1/service-facilities/occupancy', ['element_id' => $element->id, 'state' => 'occupied'], ['Authorization' => 'Bearer '.$writer])->assertOk();

    $this->getJson('/api/v1/service-facilities/occupancy', ['Authorization' => 'Bearer '.$reader])
        ->assertOk()->assertJsonPath('data.0.state', 'occupied');
});
