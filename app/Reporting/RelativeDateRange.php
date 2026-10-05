<?php

namespace App\Reporting;

use Carbon\CarbonImmutable;

/**
 * Resolves a relative date operator (e.g. "this month", "last 12 months") into a
 * concrete range [from, to) relative to a given day. Either bound may be null
 * (open). "Calendar" operators use whole calendar units (week = Monday–Sunday);
 * the "months/days" operators are rolling windows ending today.
 *
 * This is the only place with calendar logic; the query layer just applies the range.
 */
final class RelativeDateRange
{
    /** Operators that take no number. */
    public const FIXED = [
        'today', 'this_week', 'last_week', 'this_month', 'last_month', 'this_quarter', 'last_quarter',
        'this_year', 'last_year', 'year_to_date', 'before_today', 'from_today',
    ];

    /** Operators that take a number of days (0–36500). */
    public const DAYS = ['next_days', 'last_days', 'older_than_days'];

    /** Operators that take a number of months (rolling) or full calendar months (1–1200). */
    public const MONTHS = ['last_months', 'next_months', 'last_calendar_months', 'next_calendar_months'];

    /** @return list<string> */
    public static function operators(): array
    {
        return [...self::FIXED, ...self::DAYS, ...self::MONTHS];
    }

    public static function takesNumber(string $op): bool
    {
        return in_array($op, [...self::DAYS, ...self::MONTHS], true);
    }

    public static function isValidNumber(string $op, mixed $n): bool
    {
        if (! is_numeric($n) || (int) $n != $n) {
            return false;
        }

        return match (true) {
            in_array($op, self::DAYS, true) => $n >= 0 && $n <= 36500,
            in_array($op, self::MONTHS, true) => $n >= 1 && $n <= 1200,
            default => true,
        };
    }

    /** @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable} [from inclusive, to exclusive] */
    public static function resolve(string $op, ?int $n, CarbonImmutable $today): array
    {
        $today = $today->startOfDay();
        $tomorrow = $today->addDay();
        $month = $today->startOfMonth();
        $quarter = $today->startOfQuarter();
        $year = $today->startOfYear();
        $week = $today->startOfWeek(); // Monday

        return match ($op) {
            'today' => [$today, $tomorrow],
            'this_week' => [$week, $week->addWeek()],
            'last_week' => [$week->subWeek(), $week],
            'this_month' => [$month, $month->addMonthNoOverflow()],
            'last_month' => [$month->subMonthNoOverflow(), $month],
            'this_quarter' => [$quarter, $quarter->addMonthsNoOverflow(3)],
            'last_quarter' => [$quarter->subMonthsNoOverflow(3), $quarter],
            'this_year' => [$year, $year->addYear()],
            'last_year' => [$year->subYear(), $year],
            'year_to_date' => [$year, $tomorrow],
            'before_today' => [null, $today],
            'from_today' => [$today, null],
            'next_days' => [$today, $today->addDays($n + 1)],
            'last_days' => [$today->subDays($n), $tomorrow],
            'older_than_days' => [null, $today->subDays($n)],
            'last_months' => [$today->subMonthsNoOverflow($n), $tomorrow],
            'next_months' => [$today, $today->addMonthsNoOverflow($n)->addDay()],
            // Full calendar months, the current (incomplete) month is not part of them.
            'last_calendar_months' => [$month->subMonthsNoOverflow($n), $month],
            'next_calendar_months' => [$month->addMonthNoOverflow(), $month->addMonthsNoOverflow($n + 1)],
        };
    }
}
