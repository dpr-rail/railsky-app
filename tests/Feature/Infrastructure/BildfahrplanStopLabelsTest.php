<?php

use App\Filament\Admin\Pages\TimetablePlannerPage;
use App\Models\InfZuglaufmeldungType;
use App\Services\InfBuchfahrplanPdfService;
use Livewire\Livewire;
use Tests\Support\TimetableFixtures as Fx;

/**
 * The Bildfahrplan can print each stop's Zuglaufmeldung and (with the optional add-on) Schlüsselumlauf
 * text next to the train line. The page prepares both per stop; the toggles live in the view.
 */
afterEach(function () {
    InfBuchfahrplanPdfService::$stopColumnResolver = null;
    InfBuchfahrplanPdfService::$stopColumnHeader = null;
});

function plannerFixture(): array
{
    $line = Fx::line();
    $a = Fx::element($line, 'operational_point', 1.0, 'PA', 'Bf Anfang');
    $b = Fx::element($line, 'operational_point', 5.0, 'PB', 'Bf Ende');

    $path = Fx::trainPath($line, ['train_number' => '91001'], [today()->format('Y-m-d')]);
    // (a Zuglaufmeldung type is used because the SQLite schema dump the tests run on lacks stops.zlm_text)
    $zlm = InfZuglaufmeldungType::create(['code' => 'ZLM 3', 'label' => 'Zuglaufmeldung 3']);
    Fx::stop($path, $a, 1, ['departure_time' => '08:00', 'zuglaufmeldung_type_id' => $zlm->id]);
    Fx::stop($path, $b, 2, ['arrival_time' => '08:10']);

    return [$line, $path];
}

function plannerStops(): array
{
    $page = Livewire::actingAs(Fx::admin())->test(TimetablePlannerPage::class);

    return $page->instance()->getDiagramData()['trains'][0]['stops'];
}

beforeEach(fn () => Fx::enableTimetable());

it('hands the Zuglaufmeldung of each stop to the diagram, empty where there is none', function () {
    plannerFixture();

    $stops = plannerStops();

    expect($stops)->toHaveCount(2)
        ->and($stops[0]['zlm'])->toBe('ZLM 3')
        ->and($stops[1]['zlm'])->toBe('');
});

it('leaves the Schlüsselumlauf text blank without the add-on', function () {
    plannerFixture();

    expect(collect(plannerStops())->pluck('schluesselumlauf')->all())->toBe(['', '']);
});

it('asks the add-on hook for each stop and passes its text on', function () {
    plannerFixture();
    InfBuchfahrplanPdfService::$stopColumnResolver = fn ($stop) => 'Schlüssel '.$stop->sort_order;

    expect(collect(plannerStops())->pluck('schluesselumlauf')->all())->toBe(['Schlüssel 1', 'Schlüssel 2']);
});

it('uses the same Zuglaufmeldung source as the Buchfahrplan rows', function () {
    [$line, $path] = plannerFixture();

    $stops = plannerStops();
    $zlmInDiagram = $stops[0]['zlm'];

    $rows = collect((new ReflectionMethod(InfBuchfahrplanPdfService::class, 'buildRows'))
        ->invoke(app(InfBuchfahrplanPdfService::class), $path->fresh(), null));

    expect($rows->pluck('zlm_durch')->filter()->all())->toContain($zlmInDiagram);
});

it('offers only the Zuglaufmeldung toggle without the add-on, off by default', function () {
    plannerFixture();
    InfBuchfahrplanPdfService::$stopColumnResolver = null; // (a locally installed add-on would have registered one)

    Livewire::actingAs(Fx::admin())->test(TimetablePlannerPage::class)
        ->assertSeeHtml('x-model="showZlm"')
        ->assertDontSeeHtml('x-model="showSchluesselumlauf"')
        ->assertSeeHtml('showZlm:               false')
        ->assertSeeHtml('showSchluesselumlauf:  false')
        ->assertSee(__('railsky.infrastructure.train_path.diagram.show_zlm'));
});

it('offers the Schlüsselumlauf toggle once an add-on registers its column, named after the add-on', function () {
    plannerFixture();
    InfBuchfahrplanPdfService::$stopColumnResolver = fn () => 'x';
    InfBuchfahrplanPdfService::$stopColumnHeader = 'Schl.-Umlauf Plus';

    Livewire::actingAs(Fx::admin())->test(TimetablePlannerPage::class)
        ->assertSeeHtml('x-model="showSchluesselumlauf"')
        ->assertSee('Schl.-Umlauf Plus');
});

it('falls back to a translated label when the add-on gives its column no header', function () {
    plannerFixture();
    InfBuchfahrplanPdfService::$stopColumnResolver = fn () => 'x';
    InfBuchfahrplanPdfService::$stopColumnHeader = null;

    Livewire::actingAs(Fx::admin())->test(TimetablePlannerPage::class)
        ->assertSee(__('railsky.infrastructure.train_path.diagram.show_key_cycle'));
});

it('loads the Zuglaufmeldung types together with the stops (no query per stop)', function () {
    plannerFixture();
    $page = Livewire::actingAs(Fx::admin())->test(TimetablePlannerPage::class)->instance();

    $queries = 0;
    DB::listen(function ($q) use (&$queries) {
        if (str_contains($q->sql, 'inf_zuglaufmeldung_types')) {
            $queries++;
        }
    });

    $page->getDiagramData();

    expect($queries)->toBe(1); // one eager-load query for all stops, not one per stop
});
