<?php

use App\Models\ZlbConfiguration;
use App\Models\ZlbStationConfig;
use App\Services\InfBuchfahrplanPdfService;
use Tests\Support\TimetableFixtures as Fx;

/**
 * The optional Fahrdienstleiter (dispatcher) page of the combined Buchfahrplan export lists only the
 * stops that need an action from the dispatcher, across all trains, in time order.
 */
function fdlEvents(array $pages, $line = null): array
{
    $method = new ReflectionMethod(InfBuchfahrplanPdfService::class, 'buildFahrdienstleiterEvents');

    return $method->invoke(app(InfBuchfahrplanPdfService::class), $pages, $line);
}

function fdlStop(array $overrides = []): array
{
    return $overrides + ['is_stop' => true, 'element_id' => 1, 'betriebsstelle' => 'Bf A', 'code' => 'A', 'ankunft' => '08:00', 'abfahrt' => '08:02', 'gleis' => '1'];
}

function fdlPage(string $train, array $rows): array
{
    return ['trainPath' => (object) ['train_number' => $train], 'rows' => $rows, 'operatingDates' => ''];
}

it('leaves out routine stops and anything that is not a stop', function () {
    $events = fdlEvents([fdlPage('1001', [
        fdlStop(),                                                                       // routine stop: nothing for the dispatcher to do
        fdlStop(['is_stop' => false, 'element_id' => 2, 'zlm_durch' => 'ZLM 5']),         // not a stop (e.g. a signal row), ignored
    ])]);

    expect($events)->toBe([]);
});

it('lists a stop as soon as it needs a Zuglaufmeldung, a Schlüsselumlauf action or a crossing', function (array $trigger, string $field, string $expected) {
    $events = fdlEvents([fdlPage('1001', [fdlStop($trigger)])]);

    expect($events)->toHaveCount(1)->and($events[0][$field])->toBe($expected);
})->with([
    'Zuglaufmeldung' => [['zlm_durch' => 'ZLM 5'], 'zlm', 'ZLM 5'],
    'Schlüsselumlauf' => [['stop_extra' => 'Schlüssel 3 abgeben'], 'schluesselumlauf', 'Schlüssel 3 abgeben'],
    'crossing' => [['kreuzung' => '2002'], 'kreuzung', 'Kreuzung mit Zug 2002'],
    'overtaking' => [['ueberholt' => '3003'], 'kreuzung', 'Überholt Zug 3003'],
    'being overtaken' => [['wird_ueberholt' => '4004'], 'kreuzung', 'Wird überholt von Zug 4004'],
]);

it('joins several crossing remarks of one stop', function () {
    $events = fdlEvents([fdlPage('1001', [fdlStop(['kreuzung' => '2', 'ueberholt' => '3', 'wird_ueberholt' => '4'])])]);

    expect($events[0]['kreuzung'])->toBe('Kreuzung mit Zug 2 / Überholt Zug 3 / Wird überholt von Zug 4');
});

it('carries the stop data into the event', function () {
    $e = fdlEvents([fdlPage('1001', [fdlStop(['zlm_durch' => 'ZLM', 'bemerkung' => 'Hp 0 beachten'])])])[0];

    expect($e)->toMatchArray([
        'train_number' => '1001', 'betriebsstelle' => 'Bf A', 'ankunft' => '08:00', 'abfahrt' => '08:02',
        'gleis' => '1', 'bemerkung' => 'Hp 0 beachten', 'zugmeldung_nachbar' => '',
    ]);
});

it('falls back to the station code when the Betriebsstelle name is empty', function () {
    $events = fdlEvents([fdlPage('1001', [fdlStop(['betriebsstelle' => '', 'code' => 'XY', 'zlm_durch' => 'ZLM'])])]);

    expect($events[0]['betriebsstelle'])->toBe('XY');
});

it('marks stations at a Ril408 boundary of this line, and only those', function () {
    $line = Fx::line();
    $otherLine = Fx::line();
    $boundary = Fx::element($line, 'operational_point', 1.0, 'GR');
    $plain = Fx::element($line, 'operational_point', 2.0, 'PL');
    $foreign = Fx::element($otherLine, 'operational_point', 1.0, 'FR');
    $notBoundary = Fx::element($line, 'operational_point', 3.0, 'NB');

    $config = ZlbConfiguration::create(['inf_line_id' => $line->id, 'name' => 'ZLB L']);
    ZlbStationConfig::create(['zlb_configuration_id' => $config->id, 'inf_element_id' => $boundary->id, 'has_ril408_interface' => true]);
    ZlbStationConfig::create(['zlb_configuration_id' => $config->id, 'inf_element_id' => $notBoundary->id, 'has_ril408_interface' => false]);
    $otherConfig = ZlbConfiguration::create(['inf_line_id' => $otherLine->id, 'name' => 'ZLB other']);
    ZlbStationConfig::create(['zlb_configuration_id' => $otherConfig->id, 'inf_element_id' => $foreign->id, 'has_ril408_interface' => true]);

    $page = fdlPage('1001', [
        fdlStop(['element_id' => $boundary->id, 'betriebsstelle' => 'Grenze']),         // routine stop, but a boundary
        fdlStop(['element_id' => $plain->id, 'betriebsstelle' => 'Plain']),
        fdlStop(['element_id' => $foreign->id, 'betriebsstelle' => 'Fremd']),            // boundary of ANOTHER line's ZLB
        fdlStop(['element_id' => $notBoundary->id, 'betriebsstelle' => 'Keine Grenze']),
    ]);

    $events = fdlEvents([$page], $line);

    expect(collect($events)->pluck('betriebsstelle')->all())->toBe(['Grenze'])
        ->and($events[0]['zugmeldung_nachbar'])->toBe('→ Nachbar-Fdl');

    // without a line there is no boundary information at all
    expect(fdlEvents([$page], null))->toBe([]);
});

it('creates only one event when one stop matched several rows, preferring the named one', function () {
    $events = fdlEvents([fdlPage('1001', [
        fdlStop(['element_id' => 7, 'betriebsstelle' => '', 'zlm_durch' => 'ZLM']),        // e.g. a switch at the same km, name blank
        fdlStop(['element_id' => 7, 'betriebsstelle' => 'Bf Mitte', 'zlm_durch' => 'ZLM']),
    ])]);

    expect($events)->toHaveCount(1)->and($events[0]['betriebsstelle'])->toBe('Bf Mitte');
});

it('keeps stops without an element id apart', function () {
    $events = fdlEvents([fdlPage('1001', [
        fdlStop(['element_id' => null, 'betriebsstelle' => 'Ohne 1', 'zlm_durch' => 'ZLM']),
        fdlStop(['element_id' => null, 'betriebsstelle' => 'Ohne 2', 'zlm_durch' => 'ZLM']),
    ])]);

    expect($events)->toHaveCount(2);
});

it('sorts all trains chronologically by arrival, else departure, with the day starting at 04:00', function () {
    $stop = fn (string $name, ?string $arrival, ?string $departure, int $id) => fdlStop(['element_id' => $id, 'betriebsstelle' => $name, 'ankunft' => $arrival ?? '', 'abfahrt' => $departure ?? '', 'zlm_durch' => 'ZLM']);

    $events = fdlEvents([
        fdlPage('2002', [$stop('late evening', '23:50', null, 1), $stop('after midnight', '00:30', null, 2)]),
        fdlPage('1001', [$stop('morning', '08:00', '08:05', 3), $stop('departure only', null, '07:15', 4), $stop('day starts', '04:00', null, 5), $stop('no time', null, null, 6)]),
    ]);

    expect(collect($events)->pluck('betriebsstelle')->all())->toBe([
        'day starts',        // 04:00 is the start of the operating day
        'departure only',    // no arrival → departure 07:15
        'morning',
        'late evening',
        'after midnight',    // 00:30 belongs to the end of the operating day, after 23:50
        'no time',           // no time at all → last
    ]);
});

it('orders events at the same time by train number', function () {
    $stop = fn (int $id) => fdlStop(['element_id' => $id, 'ankunft' => '09:00', 'zlm_durch' => 'ZLM']);

    $events = fdlEvents([fdlPage('900', [$stop(1)]), fdlPage('100', [$stop(2)]), fdlPage('500', [$stop(3)])]);

    expect(collect($events)->pluck('train_number')->all())->toBe(['100', '500', '900']);
});

it('returns nothing for no trains', function () {
    expect(fdlEvents([]))->toBe([]);
});
