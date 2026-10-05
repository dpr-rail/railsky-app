<?php

namespace App\Console\Commands;

use App\Models\ReportSchedule;
use App\Reporting\ScheduledReportService;
use Illuminate\Console\Command;

class SendScheduledReports extends Command
{
    protected $signature = 'reports:send-scheduled {--schedule= : Send this schedule now, regardless of its time}';

    protected $description = 'Send all scheduled reports that are due by e-mail (report builder)';

    public function handle(ScheduledReportService $service): int
    {
        if ($id = $this->option('schedule')) {
            $schedule = ReportSchedule::query()->find($id);

            if (! $schedule) {
                $this->error("Schedule {$id} not found.");

                return self::FAILURE;
            }

            $result = $service->send($schedule);
            $this->info("{$result['status']}: {$result['message']}");

            return $result['status'] === 'failed' ? self::FAILURE : self::SUCCESS;
        }

        $result = $service->runDue();
        $this->info("Processed {$result['processed']} schedule(s), sent {$result['sent']} mail(s).");

        return self::SUCCESS;
    }
}
