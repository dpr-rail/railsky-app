<?php

use App\Reporting\Dataset;
use App\Reporting\Field;
use App\Reporting\FieldValueService;
use App\Reporting\RelativeDateRange;
use App\Reporting\ReportDefinitionValidator;
use App\Reporting\ReportEngine;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

class ModeTestRow extends Model
{
    protected $table = 'mode_test_rows';

    public $timestamps = false;

    protected $guarded = [];
}

function modeDataset(): Dataset
{
    $f = fn (string $c, string $t) => new Field($c, 'mode_test_rows', $c, ucfirst($c), $t);

    return new Dataset('mode_test_row', 'Test', ModeTestRow::class, stdClass::class, 'mode_test_rows', collect([
        'team' => $f('team', Field::TYPE_DIMENSION),
        'status' => $f('status', Field::TYPE_DIMENSION),
        'amount' => $f('amount', Field::TYPE_MEASURE),
        'created_on' => $f('created_on', Field::TYPE_DATE),
        'done_on' => $f('done_on', Field::TYPE_DATE),
        'happened_at' => $f('happened_at', Field::TYPE_DATE),
    ]));
}

afterEach(fn () => CarbonImmutable::setTestNow()); // a failing test must not leave the clock frozen

function engine(array $definition): array
{
    return app(ReportEngine::class)->run(modeDataset(), $definition);
}

beforeEach(function () {
    Schema::create('mode_test_rows', function ($t) {
        $t->id();
        $t->string('team')->nullable();
        $t->string('status')->nullable();
        $t->integer('amount')->nullable();
        $t->date('created_on')->nullable();
        $t->date('done_on')->nullable();
        $t->dateTime('happened_at')->nullable();
    });

    DB::table('mode_test_rows')->insert([
        ['team' => 'A', 'status' => 'open', 'amount' => 10, 'created_on' => '2026-01-05', 'done_on' => '2026-02-10'],
        ['team' => 'A', 'status' => 'open', 'amount' => 20, 'created_on' => '2026-01-20', 'done_on' => null],
        ['team' => 'B', 'status' => 'done', 'amount' => 30, 'created_on' => '2026-02-02', 'done_on' => '2026-04-01'],
        ['team' => 'B', 'status' => 'done', 'amount' => 40, 'created_on' => '2026-04-15', 'done_on' => null],
    ]);
});

// ── detail ──────────────────────────────────────────────────────────────────

it('lists records with chosen fields, sorting and a limit with truncation flag', function () {
    $result = engine(['mode' => 'detail', 'fields' => [['field' => 'team'], ['field' => 'amount'], ['field' => 'created_on']], 'sort' => ['field' => 'amount', 'dir' => 'desc'], 'limit' => 3]);

    expect($result['kind'])->toBe('detail')
        ->and($result['headers'])->toBe(['Team', 'Amount', 'Created_on'])
        ->and($result['types'])->toBe(['dimension', 'measure', 'date'])
        ->and($result['records'])->toHaveCount(3)
        ->and($result['records'][0])->toBe(['B', 40, '2026-04-15'])
        ->and($result['truncated'])->toBeTrue();
});

it('filters detail records and keeps the field order of the request', function () {
    $result = engine(['mode' => 'detail', 'fields' => [['field' => 'amount'], ['field' => 'team']], 'filters' => [['field' => 'team', 'op' => '=', 'value' => 'A']]]);

    expect(collect($result['records'])->pluck(0)->sort()->values()->all())->toBe([10, 20])
        ->and($result['truncated'])->toBeFalse();
});

// ── distribution ────────────────────────────────────────────────────────────

it('builds a histogram whose class counts add up', function () {
    $result = engine(['mode' => 'distribution', 'field' => 'amount', 'bins' => 3]);

    expect($result['series']['categories'])->toHaveCount(3)
        ->and($result['series']['categories'][0])->toBe('10 – 20')
        ->and($result['series']['series'][0]['data'])->toBe([1, 1, 2])
        ->and(array_sum($result['series']['series'][0]['data']))->toBe(4);
});

it('splits a histogram by group', function () {
    $result = engine(['mode' => 'distribution', 'field' => 'amount', 'bins' => 2, 'group' => ['field' => 'team']]);

    expect(collect($result['series']['series'])->pluck('name')->all())->toBe(['A', 'B']);
});

it('computes box plot statistics per group (linear interpolation)', function () {
    $result = engine(['mode' => 'distribution', 'shape' => 'boxplot', 'field' => 'amount']);
    $stats = collect($result['series']['series'])->mapWithKeys(fn ($s) => [$s['name'] => $s['data'][0]]);

    // values 10,20,30,40 → min 10, Q1 17.5, median 25, Q3 32.5, max 40
    expect($stats->values()->all())->toBe([10.0, 17.5, 25.0, 32.5, 40.0])
        ->and($result['boxplot'])->toBeTrue();
});

it('handles distributions without data', function () {
    $result = engine(['mode' => 'distribution', 'field' => 'amount', 'filters' => [['field' => 'team', 'op' => '=', 'value' => 'nobody']]]);

    expect($result['rows'])->toBe([]);
});

// ── time series / burn-up ───────────────────────────────────────────────────

it('fills gaps and accumulates: a burn-up of created vs. done with the remaining work', function () {
    $result = engine([
        'mode' => 'timeseries', 'bucket' => 'month',
        'series' => [
            ['label' => 'Scope', 'agg' => 'count', 'date_field' => 'created_on', 'cumulative' => true],
            ['label' => 'Done', 'agg' => 'count', 'date_field' => 'done_on', 'cumulative' => true],
        ],
        'derived' => [['label' => 'Remaining', 'minus' => [0, 1]]],
    ]);

    // Jan..Apr with gap filling: March has no data at all
    expect($result['series']['categories'])->toBe(['2026-01', '2026-02', '2026-03', '2026-04'])
        ->and(collect($result['series']['series'])->mapWithKeys(fn ($s) => [$s['name'] => $s['data']])->all())->toBe([
            'Scope' => [2, 3, 3, 4],
            'Done' => [0, 1, 1, 2],
            'Remaining' => [2, 2, 2, 2],
        ])
        ->and($result['grand_total'])->toBe([4, 2, null]);
});

it('does not accumulate unless asked, and uses empty values for gaps of avg/min/max', function () {
    $result = engine(['mode' => 'timeseries', 'bucket' => 'month', 'series' => [['agg' => 'avg', 'field' => 'amount', 'date_field' => 'created_on']]]);

    expect($result['series']['series'][0]['data'])->toBe([15, 30, null, 40]);
});

it('splits one series by a group field', function () {
    $result = engine(['mode' => 'timeseries', 'bucket' => 'month', 'group' => ['field' => 'team'], 'series' => [['agg' => 'count', 'date_field' => 'created_on']]]);
    $series = collect($result['series']['series'])->mapWithKeys(fn ($s) => [$s['name'] => $s['data']]);

    expect($series['A'])->toBe([2, 0, 0, 0])->and($series['B'])->toBe([0, 1, 0, 1]);
});

it('applies per-series filters on top of the shared ones', function () {
    $result = engine([
        'mode' => 'timeseries', 'bucket' => 'year',
        'series' => [
            ['label' => 'All', 'agg' => 'count', 'date_field' => 'created_on'],
            ['label' => 'Team A', 'agg' => 'count', 'date_field' => 'created_on', 'filters' => [['field' => 'team', 'op' => '=', 'value' => 'A']]],
        ],
    ]);

    expect(collect($result['series']['series'])->pluck('data', 'name')->all())->toBe(['All' => [4], 'Team A' => [2]]);
});

it('refuses too many time points instead of building a huge axis', function () {
    DB::table('mode_test_rows')->insert(['team' => 'A', 'created_on' => '2000-01-01']);
    config(['reporting.max_time_points' => 50]);

    engine(['mode' => 'timeseries', 'bucket' => 'day', 'series' => [['agg' => 'count', 'date_field' => 'created_on']]]);
})->throws(ValidationException::class);

it('validates time series definitions', function (array $definition) {
    engine($definition);
})->with([
    'cumulative avg' => [['mode' => 'timeseries', 'series' => [['agg' => 'avg', 'field' => 'amount', 'date_field' => 'created_on', 'cumulative' => true]]]],
    'non-date axis' => [['mode' => 'timeseries', 'series' => [['agg' => 'count', 'date_field' => 'team']]]],
    'group with two series' => [['mode' => 'timeseries', 'group' => ['field' => 'team'], 'series' => [['agg' => 'count', 'date_field' => 'created_on'], ['agg' => 'count', 'date_field' => 'done_on']]]],
    'derived from same series' => [['mode' => 'timeseries', 'series' => [['agg' => 'count', 'date_field' => 'created_on']], 'derived' => [['minus' => [0, 0]]]]],
    'unknown mode' => [['mode' => 'nonsense']],
])->throws(ValidationException::class);

// ── KPI ─────────────────────────────────────────────────────────────────────

it('compares the current period with the previous one of the same length', function () {
    DB::table('mode_test_rows')->delete();
    $today = CarbonImmutable::today();
    DB::table('mode_test_rows')->insert([
        ['team' => 'A', 'amount' => 5, 'created_on' => $today->subDays(2)->toDateString()],   // current
        ['team' => 'A', 'amount' => 5, 'created_on' => $today->subDays(10)->toDateString()],  // current
        ['team' => 'A', 'amount' => 5, 'created_on' => $today->subDays(40)->toDateString()],  // previous
        ['team' => 'A', 'amount' => 5, 'created_on' => $today->subDays(100)->toDateString()], // neither
    ]);

    $result = engine(['mode' => 'kpi', 'value' => ['agg' => 'count'], 'compare' => ['date_field' => 'created_on', 'period' => 'last_30_days']]);

    expect($result['kpi'])->toMatchArray(['value' => 2, 'previous' => 1, 'delta' => 1, 'delta_pct' => 100.0, 'period' => 'last_30_days']);
});

it('returns a single number without comparison', function () {
    $result = engine(['mode' => 'kpi', 'value' => ['agg' => 'sum', 'field' => 'amount']]);

    expect($result['kpi']['value'])->toBe(100)->and($result['kpi']['previous'])->toBeNull();
});

// ── relative date filters & top N ───────────────────────────────────────────

it('filters with relative date operators', function () {
    DB::table('mode_test_rows')->delete();
    $today = CarbonImmutable::today();
    DB::table('mode_test_rows')->insert([
        ['team' => 'past', 'done_on' => $today->subDays(30)->toDateString()],
        ['team' => 'soon', 'done_on' => $today->addDays(10)->toDateString()],
        ['team' => 'later', 'done_on' => $today->addDays(100)->toDateString()],
        ['team' => 'today', 'done_on' => $today->toDateString()],
    ]);
    $teams = fn (array $filter) => collect(engine(['mode' => 'detail', 'fields' => [['field' => 'team']], 'filters' => [['field' => 'done_on'] + $filter]])['records'])->pluck(0)->sort()->values()->all();

    expect($teams(['op' => 'next_days', 'value' => 30]))->toBe(['soon', 'today'])
        ->and($teams(['op' => 'last_days', 'value' => 60]))->toBe(['past', 'today'])
        ->and($teams(['op' => 'older_than_days', 'value' => 7]))->toBe(['past'])
        ->and($teams(['op' => 'before_today']))->toBe(['past'])
        ->and($teams(['op' => 'from_today']))->toBe(['later', 'soon', 'today']);
});

it('rejects relative date operators on non-date fields', function () {
    engine(['mode' => 'detail', 'fields' => [['field' => 'team']], 'filters' => [['field' => 'team', 'op' => 'next_days', 'value' => 5]]]);
})->throws(ValidationException::class);

it('returns the top N rows by value', function () {
    $result = engine(['rows' => [['field' => 'team']], 'values' => [['field' => 'amount', 'agg' => 'sum']], 'sort' => ['by' => 'value', 'dir' => 'desc'], 'limit' => 1]);

    expect($result['rows'])->toHaveCount(1)
        ->and($result['rows'][0]['keys'])->toBe(['B'])
        ->and($result['truncated'])->toBeFalse();
});

it('rejects a top-N limit combined with column fields', function () {
    engine(['rows' => [['field' => 'team']], 'columns' => [['field' => 'status']], 'limit' => 3]);
})->throws(ValidationException::class);

// ── calendar-aware relative date filters ─────────────────────────────────────

dataset('relative date ranges', [
    // today is Thursday 2026-10-15 (week Mon 12.10.–Sun 18.10., month Oct, quarter Oct–Dec)
    'today' => [['op' => 'today'], ['2026-10-15']],
    'this week (Mon–Sun)' => [['op' => 'this_week'], ['2026-10-12', '2026-10-15', '2026-10-18']],
    'last week' => [['op' => 'last_week'], ['2026-10-05', '2026-10-11']],
    'this month incl. first and last day' => [['op' => 'this_month'], ['2026-10-01', '2026-10-05', '2026-10-11', '2026-10-12', '2026-10-15', '2026-10-18', '2026-10-31']],
    'last month' => [['op' => 'last_month'], ['2026-09-01', '2026-09-30']],
    'this quarter' => [['op' => 'this_quarter'], ['2026-10-01', '2026-10-05', '2026-10-11', '2026-10-12', '2026-10-15', '2026-10-18', '2026-10-31', '2026-11-20', '2026-12-31']],
    'last quarter' => [['op' => 'last_quarter'], ['2026-07-01', '2026-08-31', '2026-09-01', '2026-09-30']],
    'this calendar year' => [['op' => 'this_year'], ['2026-01-01', '2026-07-01', '2026-08-31', '2026-09-01', '2026-09-30', '2026-10-01', '2026-10-05', '2026-10-11', '2026-10-12', '2026-10-15', '2026-10-18', '2026-10-31', '2026-11-20', '2026-12-31']],
    'last calendar year' => [['op' => 'last_year'], ['2025-06-15', '2025-12-31']],
    'calendar year to date' => [['op' => 'year_to_date'], ['2026-01-01', '2026-07-01', '2026-08-31', '2026-09-01', '2026-09-30', '2026-10-01', '2026-10-05', '2026-10-11', '2026-10-12', '2026-10-15']],
    'last 3 months (rolling)' => [['op' => 'last_months', 'value' => 3], ['2026-08-31', '2026-09-01', '2026-09-30', '2026-10-01', '2026-10-05', '2026-10-11', '2026-10-12', '2026-10-15']],
    'next 1 month (rolling)' => [['op' => 'next_months', 'value' => 1], ['2026-10-15', '2026-10-18', '2026-10-31']],
    'last 2 full calendar months' => [['op' => 'last_calendar_months', 'value' => 2], ['2026-08-31', '2026-09-01', '2026-09-30']],
    'next 1 full calendar month' => [['op' => 'next_calendar_months', 'value' => 1], ['2026-11-20']],
    'next 2 full calendar months' => [['op' => 'next_calendar_months', 'value' => 2], ['2026-11-20', '2026-12-31']],
]);

it('resolves calendar-aware relative date filters against a fixed "today"', function (array $filter, array $expected) {
    CarbonImmutable::setTestNow('2026-10-15 13:45:00');
    DB::table('mode_test_rows')->delete();
    $dates = ['2025-06-15', '2025-12-31', '2026-01-01', '2026-07-01', '2026-08-31', '2026-09-01', '2026-09-30', '2026-10-01', '2026-10-05', '2026-10-11', '2026-10-12', '2026-10-15', '2026-10-18', '2026-10-31', '2026-11-20', '2026-12-31'];
    DB::table('mode_test_rows')->insert(array_map(fn ($d) => ['team' => $d, 'done_on' => $d], $dates));

    $result = engine(['mode' => 'detail', 'fields' => [['field' => 'team']], 'filters' => [['field' => 'done_on'] + $filter], 'limit' => 100]);

    expect(collect($result['records'])->pluck(0)->sort()->values()->all())->toBe($expected);

    CarbonImmutable::setTestNow();
})->with('relative date ranges');

it('handles month arithmetic at the end of a month without overflowing', function () {
    CarbonImmutable::setTestNow('2026-03-31');

    // one month before 31 March must not skip into March again (28 Feb in 2026)
    [$from] = RelativeDateRange::resolve('last_months', 1, CarbonImmutable::today());
    expect($from->toDateString())->toBe('2026-02-28');

    [$from, $to] = RelativeDateRange::resolve('last_month', null, CarbonImmutable::today());
    expect([$from->toDateString(), $to->toDateString()])->toBe(['2026-02-01', '2026-03-01']);

    CarbonImmutable::setTestNow();
});

it('validates numbers of relative date operators and where they apply', function (array $filter) {
    engine(['mode' => 'detail', 'fields' => [['field' => 'team']], 'filters' => [$filter]]);
})->with([
    'zero months' => [['field' => 'done_on', 'op' => 'last_months', 'value' => 0]],
    'too many months' => [['field' => 'done_on', 'op' => 'next_calendar_months', 'value' => 5000]],
    'negative days' => [['field' => 'done_on', 'op' => 'last_days', 'value' => -1]],
    'fractional months' => [['field' => 'done_on', 'op' => 'last_months', 'value' => 1.5]],
    'number missing' => [['field' => 'done_on', 'op' => 'last_calendar_months']],
    'on a text field' => [['field' => 'team', 'op' => 'this_month']],
    'on a number field' => [['field' => 'amount', 'op' => 'this_year']],
])->throws(ValidationException::class);

it('needs no value for fixed relative operators', function () {
    expect(engine(['mode' => 'detail', 'fields' => [['field' => 'team']], 'filters' => [['field' => 'done_on', 'op' => 'this_month']]])['kind'])->toBe('detail');
});

// ── absolute date comparisons and operators per field type ───────────────────

dataset('date comparisons on timestamps', [
    // rows: A 10.05. 08:00 · B 10.05. 23:59:59 · C 11.05. 00:00 · D 09.05. 12:00
    'on the day (whole day, any time)' => [['op' => '=', 'value' => '2026-05-10'], ['A', 'B']],
    'not on the day' => [['op' => '!=', 'value' => '2026-05-10'], ['C', 'D']],
    'before the day' => [['op' => '<', 'value' => '2026-05-10'], ['D']],
    'on or before the day' => [['op' => '<=', 'value' => '2026-05-10'], ['A', 'B', 'D']],
    'after the day' => [['op' => '>', 'value' => '2026-05-10'], ['C']],
    'on or after the day' => [['op' => '>=', 'value' => '2026-05-10'], ['A', 'B', 'C']],
    'between (both days included)' => [['op' => 'between', 'value' => ['2026-05-10', '2026-05-11']], ['A', 'B', 'C']],
    'between on a single day' => [['op' => 'between', 'value' => ['2026-05-09', '2026-05-09']], ['D']],
]);

it('compares dates by whole days, also on timestamp columns', function (array $filter, array $expected) {
    DB::table('mode_test_rows')->delete();
    DB::table('mode_test_rows')->insert([
        ['team' => 'A', 'happened_at' => '2026-05-10 08:00:00'],
        ['team' => 'B', 'happened_at' => '2026-05-10 23:59:59'],
        ['team' => 'C', 'happened_at' => '2026-05-11 00:00:00'],
        ['team' => 'D', 'happened_at' => '2026-05-09 12:00:00'],
        ['team' => 'E', 'happened_at' => null],
    ]);

    $result = engine(['mode' => 'detail', 'fields' => [['field' => 'team']], 'filters' => [['field' => 'happened_at'] + $filter]]);

    expect(collect($result['records'])->pluck(0)->sort()->values()->all())->toBe($expected);
})->with('date comparisons on timestamps');

it('offers only fitting operators per field type', function () {
    $ops = fn (string $type) => ReportDefinitionValidator::operatorsFor($type);

    expect($ops('date'))->toContain('between', '<', 'this_month', 'last_calendar_months')->not->toContain('like', 'in')
        ->and($ops('dimension'))->toContain('like', 'in')->not->toContain('>', 'between', 'this_month')
        ->and($ops('measure'))->toContain('>=', 'in')->not->toContain('like', 'between', 'this_month')
        ->and($ops('boolean'))->toBe(['=', 'null', 'not_null']);
});

it('rejects operators and values that do not fit the field', function (array $filter) {
    engine(['mode' => 'detail', 'fields' => [['field' => 'team']], 'filters' => [$filter]]);
})->with([
    'contains on a date' => [['field' => 'done_on', 'op' => 'like', 'value' => '2026']],
    'is one of on a date' => [['field' => 'done_on', 'op' => 'in', 'value' => ['2026-01-01']]],
    'greater than on text' => [['field' => 'team', 'op' => '>', 'value' => 'A']],
    'between on text' => [['field' => 'team', 'op' => 'between', 'value' => ['a', 'b']]],
    'between on a number' => [['field' => 'amount', 'op' => 'between', 'value' => [1, 2]]],
    'date in the wrong format' => [['field' => 'done_on', 'op' => '=', 'value' => '10.05.2026']],
    'impossible date' => [['field' => 'done_on', 'op' => '>=', 'value' => '2026-02-31']],
    'range from after to' => [['field' => 'done_on', 'op' => 'between', 'value' => ['2026-05-11', '2026-05-10']]],
    'range not a pair' => [['field' => 'done_on', 'op' => 'between', 'value' => '2026-05-10']],
    'range with an empty end' => [['field' => 'done_on', 'op' => 'between', 'value' => ['2026-05-10', '']]],
])->throws(ValidationException::class);

// ── category value picker and "is none of" ───────────────────────────────────

it('lists the existing values of a category field with counts, most frequent first', function () {
    DB::table('mode_test_rows')->insert([['team' => 'C'], ['team' => 'B'], ['team' => null]]);

    $result = app(FieldValueService::class)->distinct(modeDataset(), 'team');

    // A×2, B×3, C×1; the empty value is not a pickable category
    expect($result['values'])->toBe([['v' => 'B', 'n' => 3], ['v' => 'A', 'n' => 2], ['v' => 'C', 'n' => 1]])
        ->and($result['more'])->toBeFalse();
});

it('searches values and treats % and _ literally', function () {
    DB::table('mode_test_rows')->insert([['team' => '50% rebate'], ['team' => 'plain']]);
    $service = app(FieldValueService::class);

    expect(collect($service->distinct(modeDataset(), 'team', '%')['values'])->pluck('v')->all())->toBe(['50% rebate'])
        ->and(collect($service->distinct(modeDataset(), 'team', 'pla')['values'])->pluck('v')->all())->toBe(['plain'])
        ->and($service->distinct(modeDataset(), 'team', 'zzz')['values'])->toBe([]);
});

it('caps the list and says there are more values', function () {
    DB::table('mode_test_rows')->insert([['team' => 'C'], ['team' => 'D'], ['team' => 'E']]);

    $result = app(FieldValueService::class)->distinct(modeDataset(), 'team', '', 3);

    expect($result['values'])->toHaveCount(3)->and($result['more'])->toBeTrue();
});

it('lists values only for category fields', function (string $field) {
    app(FieldValueService::class)->distinct(modeDataset(), $field);
})->with(['number' => 'amount', 'date' => 'done_on', 'unknown' => 'password'])->throws(InvalidArgumentException::class);

it('filters by a picked set of values and by its complement, keeping records without a value', function () {
    DB::table('mode_test_rows')->insert([['team' => null, 'amount' => 1]]);
    $teams = fn (string $op, array $values) => collect(engine(['mode' => 'detail', 'fields' => [['field' => 'team']], 'filters' => [['field' => 'team', 'op' => $op, 'value' => $values]], 'limit' => 50])['records'])
        ->pluck(0)->map(fn ($t) => $t ?? '∅')->sort()->values()->all();

    expect($teams('in', ['A']))->toBe(['A', 'A'])
        ->and($teams('not_in', ['A']))->toBe(['B', 'B', '∅'])   // "is none of A" still includes the record with no team
        ->and($teams('in', ['A', 'B']))->toBe(['A', 'A', 'B', 'B']);
});

it('validates value lists and where "is none of" applies', function (array $filter) {
    engine(['mode' => 'detail', 'fields' => [['field' => 'team']], 'filters' => [$filter]]);
})->with([
    'not_in on a number' => [['field' => 'amount', 'op' => 'not_in', 'value' => [1]]],
    'not_in on a date' => [['field' => 'done_on', 'op' => 'not_in', 'value' => ['2026-01-01']]],
    'empty list' => [['field' => 'team', 'op' => 'in', 'value' => []]],
    'list expected' => [['field' => 'team', 'op' => 'not_in', 'value' => 'A']],
    'too many values' => [['field' => 'team', 'op' => 'in', 'value' => array_map(fn ($i) => "v{$i}", range(1, 501))]],
])->throws(ValidationException::class);

it('matches the "contains" filter literally, including % and _', function () {
    DB::table('mode_test_rows')->delete();
    DB::table('mode_test_rows')->insert([['team' => '50% rebate'], ['team' => '50 rebate'], ['team' => 'a_b'], ['team' => 'axb']]);
    $found = fn (string $term) => collect(engine(['mode' => 'detail', 'fields' => [['field' => 'team']], 'filters' => [['field' => 'team', 'op' => 'like', 'value' => $term]]])['records'])->pluck(0)->sort()->values()->all();

    expect($found('%'))->toBe(['50% rebate'])
        ->and($found('a_b'))->toBe(['a_b'])        // _ is not a wildcard
        ->and($found('REBATE'))->toBe(['50 rebate', '50% rebate']); // case-insensitive
});
