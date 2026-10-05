<?php

use App\Reporting\Dataset;
use App\Reporting\Field;
use App\Reporting\PivotService;
use App\Reporting\ReportDefinitionValidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

class ReportTestRow extends Model
{
    protected $table = 'report_test_rows';

    public $timestamps = false;

    protected $guarded = [];
}

function reportTestDataset(): Dataset
{
    $f = fn (string $c, string $t) => new Field($c, 'report_test_rows', $c, ucfirst($c), $t);

    return new Dataset(
        key: 'report_test_row',
        label: 'Test',
        modelClass: ReportTestRow::class,
        resourceClass: stdClass::class,
        table: 'report_test_rows',
        fields: collect([
            'status' => $f('status', Field::TYPE_DIMENSION),
            'team' => $f('team', Field::TYPE_DIMENSION),
            'amount' => $f('amount', Field::TYPE_MEASURE),
            'happened_on' => $f('happened_on', Field::TYPE_DATE),
        ]),
    );
}

beforeEach(function () {
    Schema::create('report_test_rows', function ($t) {
        $t->id();
        $t->string('status')->nullable();
        $t->string('team')->nullable();
        $t->integer('amount')->nullable();
        $t->date('happened_on')->nullable();
    });

    DB::table('report_test_rows')->insert([
        ['status' => 'open', 'team' => 'A', 'amount' => 10, 'happened_on' => '2026-01-05'],
        ['status' => 'open', 'team' => 'A', 'amount' => 20, 'happened_on' => '2026-01-20'],
        ['status' => 'open', 'team' => 'B', 'amount' => 30, 'happened_on' => '2026-02-02'],
        ['status' => 'done', 'team' => 'B', 'amount' => 40, 'happened_on' => '2026-02-10'],
        ['status' => null, 'team' => 'A', 'amount' => null, 'happened_on' => null],
    ]);
});

it('pivots rows by columns with exact totals', function () {
    $result = app(PivotService::class)->run(reportTestDataset(), [
        'rows' => [['field' => 'status']],
        'columns' => [['field' => 'team']],
        'values' => [['field' => 'amount', 'agg' => 'sum'], ['field' => 'amount', 'agg' => 'avg']],
    ]);

    expect($result['columns'])->toBe([['A'], ['B']]);

    $rows = collect($result['rows'])->keyBy(fn ($r) => $r['keys'][0]);

    expect($rows['open']['cells'][0][0])->toBe(30)       // open/A sum
        ->and($rows['open']['cells'][1][0])->toBe(30)    // open/B sum
        ->and($rows['done']['cells'][0][0])->toBeNull()  // no done/A
        ->and($rows['open']['total'][0])->toBe(60)
        ->and($rows['open']['total'][1])->toBe(20)       // avg(10,20,30), not the average of cell averages (15, 30)
        ->and($result['grand_total'][0])->toBe(100)
        ->and($result['grand_total'][1])->toBe(25)       // avg(10,20,30,40); NULL ignored
        ->and($result['column_totals'][0][0])->toBe(30);

    // NULL dimension values get an explicit label instead of disappearing.
    expect($rows->keys()->all())->toContain((string) __('railsky.reports.empty_value'));
});

it('keeps the order of the requested values', function () {
    $result = app(PivotService::class)->run(reportTestDataset(), [
        'values' => [['agg' => 'count'], ['field' => 'amount', 'agg' => 'sum']],
    ]);

    expect($result['value_labels'])->toBe([
        __('railsky.pages.report_builder.agg.count'),
        __('railsky.pages.report_builder.agg.sum').' (Amount)',
    ])
        ->and($result['grand_total'])->toBe([5, 100]);
});

it('builds chart series from a flat result', function () {
    $result = app(PivotService::class)->run(reportTestDataset(), [
        'rows' => [['field' => 'team']],
        'values' => [['agg' => 'count']],
    ]);

    expect($result['columns'])->toBe([])
        ->and($result['series']['categories'])->toBe(['A', 'B'])
        ->and($result['series']['series'][0]['data'])->toBe([3, 2]);
});

it('buckets dates by month', function () {
    $result = app(PivotService::class)->run(reportTestDataset(), [
        'rows' => [['field' => 'happened_on', 'bucket' => 'month']],
        'values' => [['field' => 'amount', 'agg' => 'sum']],
        'filters' => [['field' => 'happened_on', 'op' => 'not_null']],
    ]);

    expect(collect($result['rows'])->mapWithKeys(fn ($r) => [$r['keys'][0] => $r['total'][0]])->all())
        ->toBe(['2026-01' => 30, '2026-02' => 70]);
});

it('applies filters with bound values', function () {
    $result = app(PivotService::class)->run(reportTestDataset(), [
        'values' => [['agg' => 'count']],
        'filters' => [
            ['field' => 'team', 'op' => 'in', 'value' => ['A']],
            ['field' => 'amount', 'op' => '>=', 'value' => 15],
        ],
    ]);

    expect($result['grand_total'][0])->toBe(1);
});

it('rejects unknown fields, bad aggregations and bucket misuse', function (array $definition) {
    app(ReportDefinitionValidator::class)->validate($definition, reportTestDataset());
})->with([
    'unknown row field' => [['rows' => [['field' => 'password']]]],
    'sql injection attempt' => [['rows' => [['field' => 'status; drop table users']]]],
    'sum on dimension' => [['values' => [['field' => 'status', 'agg' => 'sum']]]],
    'bucket on non-date' => [['rows' => [['field' => 'status', 'bucket' => 'month']]]],
    'unknown operator' => [['filters' => [['field' => 'status', 'op' => 'or 1=1', 'value' => 'x']]]],
    'non numeric measure filter' => [['filters' => [['field' => 'amount', 'op' => '=', 'value' => 'abc']]]],
])->throws(ValidationException::class);
