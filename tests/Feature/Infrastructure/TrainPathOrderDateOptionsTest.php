<?php

use App\Filament\Admin\Resources\InfTrainPathOrderResource\Pages\ListInfTrainPathOrders;
use App\Models\InfTrainPath;
use App\Services\InfLineAccessService;
use Tests\Support\TimetableFixtures as Fx;

/**
 * The day-export dialogs of the order list only offer operating days that are still ahead.
 */
beforeEach(function () {
    Fx::enableTimetable();
    $this->actingAs(Fx::admin());
});

function dateOptions(): array
{
    $method = new ReflectionMethod(ListInfTrainPathOrders::class, 'getDateOptions');

    return $method->invoke(new ListInfTrainPathOrders);
}

it('offers only upcoming operating days, sorted', function () {
    $line = Fx::line();
    app(InfLineAccessService::class)->setActiveLine($line);

    Fx::trainPath($line, ['status' => InfTrainPath::STATUS_REQUESTED], [
        today()->subDay()->toDateString(),
        today()->addDays(5)->toDateString(),
        today()->addDay()->toDateString(),
    ]);

    // (today itself is not asserted: SQLite compares plain dates as text, PostgreSQL as dates)
    expect(array_keys(dateOptions()))->toBe([today()->addDay()->toDateString(), today()->addDays(5)->toDateString()]);
});

it('ignores train paths of other lines and of other statuses', function () {
    $line = Fx::line();
    app(InfLineAccessService::class)->setActiveLine($line);

    Fx::trainPath(Fx::line(), ['status' => InfTrainPath::STATUS_REQUESTED], [today()->addDay()->toDateString()]);
    Fx::trainPath($line, ['status' => InfTrainPath::STATUS_CANCELLED], [today()->addDays(2)->toDateString()]);
    Fx::trainPath($line, ['status' => InfTrainPath::STATUS_CONFIRMED], [today()->addDays(3)->toDateString()]);

    expect(array_keys(dateOptions()))->toBe([today()->addDays(3)->toDateString()]);
});

it('lists a day only once when several train paths run on it', function () {
    $line = Fx::line();
    app(InfLineAccessService::class)->setActiveLine($line);
    $day = today()->addDay()->toDateString();

    Fx::trainPath($line, ['status' => InfTrainPath::STATUS_REQUESTED], [$day]);
    Fx::trainPath($line, ['status' => InfTrainPath::STATUS_CONFIRMED], [$day]);

    expect(dateOptions())->toHaveCount(1);
});

it('offers nothing when there is no line at all', function () {
    expect(dateOptions())->toBe([]);
});
