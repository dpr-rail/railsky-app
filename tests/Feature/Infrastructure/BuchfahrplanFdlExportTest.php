<?php

use App\Mail\BuchfahrplanCombinedMail;
use App\Models\InfZuglaufmeldungType;
use App\Services\InfBuchfahrplanPdfService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Tests\Support\TimetableFixtures as Fx;

/**
 * The "Fahrdienstleiter-Tabelle anhängen" option of the combined day export: the flag has to travel from
 * the export form / route / mail to the service and end up as a page in the PDF.
 */
function fdlPathWithZlm(string $date = '2026-11-02'): array
{
    $line = Fx::line();
    $type = Fx::elementType('operational_point');
    $type->update(['show_in_vzg' => true]);
    $a = Fx::element($line, $type, 1.0, 'AA', 'Bf Anfang');
    $b = Fx::element($line, $type, 5.0, 'BB', 'Bf Ende');

    $path = Fx::trainPath($line, ['train_number' => '60123'], [$date]);
    // (the Zuglaufmeldung comes from its type here: the SQLite schema dump the tests run on lacks the zlm_text column)
    $zlm = InfZuglaufmeldungType::create(['code' => 'ZLM 7', 'label' => 'Zuglaufmeldung 7']);
    Fx::stop($path, $a, 1, ['departure_time' => '08:00', 'zuglaufmeldung_type_id' => $zlm->id]);
    Fx::stop($path, $b, 2, ['arrival_time' => '08:10']);

    return [$path, $date];
}

/** Runs generateCombinedRaw and returns the data handed to the PDF view. */
function captureCombinedViewData(array $ids, string $date, bool $includeFdlTable): array
{
    $captured = [];
    View::composer('pdf.buchfahrplan-combined', function ($view) use (&$captured) {
        $captured = $view->getData();
    });

    $pdf = app(InfBuchfahrplanPdfService::class)->generateCombinedRaw($ids, $date, false, null, $includeFdlTable);
    expect(str_starts_with($pdf, '%PDF'))->toBeTrue();

    return $captured;
}

it('adds the Fahrdienstleiter page to the combined PDF only when asked', function () {
    [$path, $date] = fdlPathWithZlm();

    $with = captureCombinedViewData([$path->id], $date, true);
    $without = captureCombinedViewData([$path->id], $date, false);

    expect($with['showFdlTable'])->toBeTrue()
        ->and($with['fdlEvents'])->toHaveCount(1)
        ->and($with['fdlEvents'][0])->toMatchArray(['train_number' => '60123', 'zlm' => 'ZLM 7', 'betriebsstelle' => 'Bf Anfang', 'abfahrt' => '08:00'])
        ->and($without['showFdlTable'])->toBeFalse()
        ->and($without['fdlEvents'])->toBe([]);

    $htmlWith = view('pdf.buchfahrplan-combined', $with)->render();
    $htmlWithout = view('pdf.buchfahrplan-combined', $without)->render();

    expect($htmlWith)->toContain('id="fdl_table"')->toContain('ZLM 7')
        ->and($htmlWithout)->not->toContain('id="fdl_table"');
});

it('passes the option on from the export route', function (string $query, bool $expected) {
    $this->actingAs(createUser());
    $this->mock(InfBuchfahrplanPdfService::class, function ($mock) use ($expected) {
        $mock->shouldReceive('generateCombined')->once()
            ->withArgs(fn ($ids, $date, $overview, $diagram, $fdlTable) => $fdlTable === $expected && $ids === [1, 2])
            ->andReturn(response('pdf'));
    });

    $this->get('/admin/train-paths/combined-buchfahrplan.pdf?trains=1,2&date=2026-11-02'.$query)->assertOk();
})->with([
    'option set' => ['&fdl_table=1', true],
    'option off' => ['&fdl_table=0', false],
    'option spelled "false"' => ['&fdl_table=false', false],
    'option spelled "true"' => ['&fdl_table=true', true],
    'option missing' => ['', false],
]);

it('reads the overview flag of the export route as a boolean as well', function (string $query, bool $expected) {
    $this->actingAs(createUser());
    $this->mock(InfBuchfahrplanPdfService::class, function ($mock) use ($expected) {
        $mock->shouldReceive('generateCombined')->once()
            ->withArgs(fn ($ids, $date, $overview) => $overview === $expected)
            ->andReturn(response('pdf'));
    });

    $this->get('/admin/train-paths/combined-buchfahrplan.pdf?trains=1&date=2026-11-02'.$query)->assertOk();
})->with([
    'on' => ['&overview=1', true],
    'false' => ['&overview=false', false],
    'missing' => ['', false],
]);

it('requires a login for the combined export route', function () {
    $this->getJson('/admin/train-paths/combined-buchfahrplan.pdf?trains=1&fdl_table=1')->assertUnauthorized();
});

it('sends a guest in the browser to the login page instead of failing', function () {
    $this->get('/admin/train-paths/combined-buchfahrplan.pdf?trains=1')->assertRedirect(route('filament.admin.auth.login'));
});

it('has the zlm_text column of a train path stop in the test schema', function () {
    expect(Schema::hasColumn('inf_train_path_stops', 'zlm_text'))->toBeTrue();
});

it('hands the option on from the mail to the PDF service', function (bool $flag) {
    $this->mock(InfBuchfahrplanPdfService::class, function ($mock) use ($flag) {
        $mock->shouldReceive('generateCombinedRaw')->once()
            ->withArgs(fn ($ids, $date, $overview, $diagram, $includeFdl) => $includeFdl === $flag && $ids === [5] && $date === '2026-11-02')
            ->andReturn('%PDF-fake');
    });

    $mail = new BuchfahrplanCombinedMail(trainPathIds: [5], dateFilter: '2026-11-02', includeFdlTable: $flag);
    $attachment = $mail->attachments()[0];

    // resolve the data attachment through the public API: the data strategy receives the content closure
    $content = $attachment->attachWith(fn () => null, fn ($data) => $data());

    expect($content)->toBe('%PDF-fake');
})->with([true, false]);

it('keeps the option off by default for the mail', function () {
    expect((new BuchfahrplanCombinedMail([1], '2026-11-02'))->includeFdlTable)->toBeFalse();
});
