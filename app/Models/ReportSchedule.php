<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * E-mail schedule of a saved report. Recipients are internal users (directly or via role);
 * every recipient gets the report computed with their own permissions, never the owner's.
 */
class ReportSchedule extends Model
{
    use SoftDeletes;

    public const FREQUENCIES = ['daily', 'weekly', 'monthly'];

    public const FORMATS = ['pdf', 'xlsx', 'csv'];

    /** A schedule that failed this many times in a row is paused. */
    public const MAX_FAILURES = 5;

    /** Same defaults as the table, so a schedule created in code behaves like one created in the form. */
    protected $attributes = [
        'is_active' => true,
        'format' => 'pdf',
        'consecutive_failures' => 0,
    ];

    protected $fillable = [
        'saved_report_id', 'user_id', 'frequency', 'weekday', 'day_of_month', 'time_of_day', 'format',
        'recipient_user_ids', 'recipient_roles', 'is_active', 'next_run_at', 'last_run_at', 'last_status', 'last_message', 'consecutive_failures',
    ];

    protected function casts(): array
    {
        return [
            'recipient_user_ids' => 'array',
            'recipient_roles' => 'array',
            'is_active' => 'boolean',
            'next_run_at' => 'datetime',
            'last_run_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Keep next_run_at in step with the timing fields (status updates after a run do not touch it).
        static::saving(function (self $schedule) {
            if (! $schedule->is_active) {
                $schedule->next_run_at = null;
            } elseif ($schedule->next_run_at === null || $schedule->isDirty(['frequency', 'weekday', 'day_of_month', 'time_of_day', 'is_active'])) {
                $schedule->next_run_at = $schedule->computeNextRun();
            }
        });
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(SavedReport::class, 'saved_report_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The first run time strictly after $from (default: now), in the application time zone. */
    public function computeNextRun(?CarbonImmutable $from = null): CarbonImmutable
    {
        $from ??= CarbonImmutable::now();
        [$hour, $minute] = array_map('intval', explode(':', $this->time_of_day ?: '08:00'));

        switch ($this->frequency) {
            case 'weekly':
                $weekday = min(max((int) ($this->weekday ?: 1), 1), 7);
                $candidate = $from->startOfWeek()->addDays($weekday - 1)->setTime($hour, $minute);

                return $candidate > $from ? $candidate : $candidate->addWeek();

            case 'monthly':
                // 1–28 so every month has the day
                $day = min(max((int) ($this->day_of_month ?: 1), 1), 28);
                $candidate = $from->startOfMonth()->addDays($day - 1)->setTime($hour, $minute);

                return $candidate > $from ? $candidate : $from->startOfMonth()->addMonthNoOverflow()->addDays($day - 1)->setTime($hour, $minute);

            default:
                $candidate = $from->setTime($hour, $minute);

                return $candidate > $from ? $candidate : $candidate->addDay();
        }
    }

    /**
     * Active users with an e-mail address, from the direct recipients and the roles.
     *
     * @return Collection<int, User>
     */
    public function recipients(): Collection
    {
        $ids = array_filter((array) $this->recipient_user_ids);
        $roles = array_filter((array) $this->recipient_roles);

        if ($ids === [] && $roles === []) {
            return collect();
        }

        return User::query()
            ->where('is_active', true)
            ->whereNotNull('email')
            ->where(function ($q) use ($ids, $roles) {
                $q->whereIn('id', $ids ?: [0]);

                if ($roles !== []) {
                    $q->orWhereHas('roles', fn ($r) => $r->whereIn('name', $roles));
                }
            })
            ->get();
    }

    /** Human readable timing, e.g. "Weekly Monday at 08:00". */
    public function describe(): string
    {
        return match ($this->frequency) {
            'weekly' => __('railsky.report_schedules.summary.weekly', ['day' => __('railsky.report_schedules.weekdays.'.(int) $this->weekday), 'time' => $this->time_of_day]),
            'monthly' => __('railsky.report_schedules.summary.monthly', ['day' => (int) $this->day_of_month, 'time' => $this->time_of_day]),
            default => __('railsky.report_schedules.summary.daily', ['time' => $this->time_of_day]),
        };
    }
}
