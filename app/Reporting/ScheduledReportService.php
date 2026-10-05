<?php

namespace App\Reporting;

use App\Filament\Admin\Pages\ReportBuilder;
use App\Mail\ScheduledReportMail;
use App\Models\ReportSchedule;
use App\Models\SavedReport;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\ModuleAccessService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

/**
 * Sends scheduled reports by e-mail.
 *
 * Security model: a schedule never sends "the owner's view" to other people. Each recipient gets the
 * report computed with *their own* permissions, modules and division access, so a recipient without
 * access to the underlying data is skipped instead of receiving it. Only internal users are
 * recipients — there is no free-text address.
 */
class ScheduledReportService
{
    private const BATCH = 50;

    public function __construct(
        private readonly ReportExportService $exports,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Send every schedule that is due. Each one is claimed atomically first, so overlapping
     * scheduler runs (or two servers) can never send the same run twice.
     *
     * @return array{processed: int, sent: int}
     */
    public function runDue(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();

        if (! app(ModuleAccessService::class)->isModuleEnabled('report_builder')) {
            return ['processed' => 0, 'sent' => 0];
        }

        $due = ReportSchedule::query()
            ->where('is_active', true)->whereNotNull('next_run_at')->where('next_run_at', '<=', $now)
            ->orderBy('next_run_at')->limit(self::BATCH)->get();

        $processed = $sent = 0;

        foreach ($due as $schedule) {
            // A server that was down catches up with ONE run and then continues in the future.
            $claimed = ReportSchedule::query()->whereKey($schedule->id)->where('next_run_at', $schedule->next_run_at)
                ->update(['next_run_at' => $schedule->computeNextRun($now)]);

            if (! $claimed) {
                continue;
            }

            $processed++;
            $sent += $this->send($schedule->refresh())['sent'];
        }

        return ['processed' => $processed, 'sent' => $sent];
    }

    /**
     * Send one schedule. With $only the report goes to that one user and the schedule's status is left
     * untouched (used for "send me a test").
     *
     * @return array{sent: int, skipped: int, failed: int, status: string, message: string}
     */
    public function send(ReportSchedule $schedule, ?User $only = null): array
    {
        $previous = Auth::user();

        try {
            return $this->deliver($schedule, $only);
        } finally {
            $previous ? Auth::setUser($previous) : Auth::forgetUser();
        }
    }

    private function deliver(ReportSchedule $schedule, ?User $only): array
    {
        $report = $schedule->report;
        $owner = $schedule->owner;

        // The schedule only runs while its owner could still create it: active, module access, report visible.
        if (! $report || ! $owner || ! $owner->is_active) {
            return $this->finish($schedule, $only, 0, 0, 0, 'paused', __('railsky.report_schedules.status_message.owner_gone'), pause: true);
        }

        Auth::setUser($owner);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        if (! ReportBuilder::canAccess() || ! SavedReport::query()->visibleTo($owner)->whereKey($report->id)->exists()) {
            return $this->finish($schedule, $only, 0, 0, 0, 'paused', __('railsky.report_schedules.status_message.owner_no_access'), pause: true);
        }

        $recipients = $only ? collect([$only]) : $schedule->recipients();

        if ($recipients->isEmpty()) {
            return $this->finish($schedule, $only, 0, 0, 0, 'skipped', __('railsky.report_schedules.status_message.no_recipients'));
        }

        $sent = $skipped = $failed = 0;
        $skippedWho = [];

        foreach ($recipients as $recipient) {
            Auth::setUser($recipient);
            Filament::setCurrentPanel(Filament::getPanel('admin'));

            // A fresh runner per recipient: dataset access is resolved for *this* user.
            $run = app(ReportRunner::class)->runSaved($report);

            if (isset($run['error'])) {
                $skipped++;
                $skippedWho[] = $recipient->email;

                continue;
            }

            try {
                $this->mail($schedule, $report, $recipient, $run['result']);
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                report($e);
            }
        }

        $status = match (true) {
            $sent > 0 && $failed === 0 => 'ok',
            $sent > 0 => 'partial',
            $failed > 0 => 'failed',
            default => 'skipped',
        };
        $message = __('railsky.report_schedules.status_message.summary', ['sent' => $sent, 'skipped' => $skipped, 'failed' => $failed])
            .($skippedWho ? ' — '.__('railsky.report_schedules.status_message.no_access', ['who' => implode(', ', array_slice($skippedWho, 0, 5))]) : '');

        return $this->finish($schedule, $only, $sent, $skipped, $failed, $status, $message);
    }

    private function mail(ReportSchedule $schedule, SavedReport $report, User $recipient, array $result): void
    {
        $table = $this->exports->table($result);
        $dataset = app(DatasetRegistry::class)->find($report->dataset);

        $content = match ($schedule->format) {
            'csv' => $this->exports->csv($table),
            'xlsx' => $this->exports->xlsx($table, $report->name),
            default => $this->exports->pdf($table, [
                'title' => $report->name, 'dataset' => $dataset?->label, 'mode' => $report->definition['mode'] ?? 'pivot',
                'user' => $recipient->name, 'generated_at' => now()->isoFormat('L LT'),
            ]),
        };
        $format = in_array($schedule->format, ReportExportService::FORMATS, true) ? $schedule->format : 'pdf';

        Mail::to($recipient->email)->send(new ScheduledReportMail(
            reportName: $report->name,
            filename: $this->exports->filename($report->name, $format),
            content: $content,
            mime: strtok(ReportExportService::MIME[$format], ';'),
            rows: count($table['rows']),
            datasetLabel: $dataset?->label,
            timing: $schedule->describe(),
            openUrl: ReportBuilder::getUrl(['report' => $report->id]),
        ));

        $this->audit->logReportExport($format, $report->dataset, $report->name, count($table['rows']), $report->id, 'scheduled-mail', $recipient);
    }

    private function finish(ReportSchedule $schedule, ?User $only, int $sent, int $skipped, int $failed, string $status, string $message, bool $pause = false): array
    {
        if ($only === null) {
            $failures = $status === 'failed' ? $schedule->consecutive_failures + 1 : 0;
            $exhausted = $failures >= ReportSchedule::MAX_FAILURES;

            $schedule->forceFill([
                'last_run_at' => now(),
                'last_status' => $status,
                'last_message' => mb_substr($message.($exhausted ? ' — '.__('railsky.report_schedules.status_message.disabled') : ''), 0, 1000),
                'consecutive_failures' => $failures,
                'is_active' => $pause || $exhausted ? false : (bool) $schedule->is_active,
            ])->save();
        }

        return ['sent' => $sent, 'skipped' => $skipped, 'failed' => $failed, 'status' => $status, 'message' => $message];
    }
}
