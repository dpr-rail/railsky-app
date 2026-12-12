<?php

namespace App\Console\Commands;

use App\Models\InfInspectionExecution;
use App\Models\InfUserLineAssignment;
use App\Models\User;
use App\Notifications\InspectionDueNotification;
use App\Notifications\InspectionOverdueNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class NotifyUpcomingInspections extends Command
{
    protected $signature = 'inspections:notify-upcoming {--days=7 : Days until due date to notify}';

    protected $description = 'Notify users about upcoming or overdue infrastructure inspections';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        $this->info("Checking inspections due within {$days} day(s)...");

        $notified = 0;

        if ($days === 1) {
            // Daily check: also notify about overdue inspections
            $overdueExecutions = InfInspectionExecution::overdue()
                ->with(['element.line', 'inspectionEvent'])
                ->get();

            foreach ($overdueExecutions as $execution) {
                $users = $this->getUsersForExecution($execution);

                foreach ($users as $user) {
                    $user->notify(new InspectionOverdueNotification($execution));
                    $notified++;
                }
            }

            $this->info("Sent {$notified} overdue notifications.");
        }

        // Notify about upcoming inspections
        $upcomingExecutions = InfInspectionExecution::dueWithinDays($days)
            ->whereDate('planned_date', '>=', now()->toDateString())
            ->with(['element.line', 'inspectionEvent'])
            ->get();

        $upcomingNotified = 0;

        foreach ($upcomingExecutions as $execution) {
            $daysUntilDue = now()->diffInDays($execution->planned_date);
            $users = $this->getUsersForExecution($execution);

            foreach ($users as $user) {
                $user->notify(new InspectionDueNotification($execution, $daysUntilDue));
                $upcomingNotified++;
            }
        }

        $this->info("Sent {$upcomingNotified} upcoming inspection notifications (due within {$days} days).");

        return Command::SUCCESS;
    }

    /**
     * Get users who should be notified for this execution.
     * Users with inspector/admin/editor role on the element's line.
     */
    private function getUsersForExecution(InfInspectionExecution $execution): Collection
    {
        $line = $execution->element?->line;

        if (! $line) {
            return collect();
        }

        return User::whereHas('infLineAssignments', function ($query) use ($line) {
            $query->where('line_id', $line->id)
                ->whereIn('role', [
                    InfUserLineAssignment::ROLE_ADMIN,
                    InfUserLineAssignment::ROLE_EDITOR,
                    InfUserLineAssignment::ROLE_INSPECTOR,
                ]);
        })->get();
    }
}
