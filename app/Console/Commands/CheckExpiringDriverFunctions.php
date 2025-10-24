<?php

namespace App\Console\Commands;

use App\Models\EmployeeFunctionAssignment;
use App\Models\AuthorityReport;
use App\Models\Employee;
use App\Models\Tenant;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Notifications\Actions\Action as NotificationAction;
use App\Filament\Admin\Resources\AuthorityReportResource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckExpiringDriverFunctions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'driver-functions:check-expiring {--days=7 : Number of days before expiry to send notification}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for expiring driver functions and suggest creating employment end reports';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = (int) $this->option('days');
        $this->info("Checking for driver functions expiring in the next {$days} days...");

        $expiringFunctions = EmployeeFunctionAssignment::query()
            ->with(['employee', 'employeeFunction', 'employee.tenant'])
            ->whereHas('employeeFunction', function ($query) {
                $query->where('is_driver_function', true);
            })
            ->where('is_active', true)
            ->whereNotNull('valid_until')
            ->whereBetween('valid_until', [
                now(),
                now()->addDays($days)
            ])
            ->get();

        if ($expiringFunctions->isEmpty()) {
            $this->info('No expiring driver functions found.');
            return Command::SUCCESS;
        }

        $this->info("Found {$expiringFunctions->count()} expiring driver function(s).");

        foreach ($expiringFunctions as $assignment) {
            $this->processExpiringFunction($assignment);
        }

        $this->info('Finished processing expiring driver functions.');
        return Command::SUCCESS;
    }

    /**
     * Process a single expiring function assignment
     */
    protected function processExpiringFunction(EmployeeFunctionAssignment $assignment): void
    {
        $employee = $assignment->employee;
        $tenant = $employee->tenant;

        if (!$tenant) {
            Log::warning('Cannot process expiring function: Tenant not found', [
                'assignment_id' => $assignment->id,
                'employee_id' => $employee->id,
            ]);
            return;
        }

        $daysUntilExpiry = now()->diffInDays($assignment->valid_until, false);
        $expiryDate = $assignment->valid_until->format('d.m.Y');

        $this->line("Processing: {$employee->full_name} - Expires on {$expiryDate} ({$daysUntilExpiry} days)");

        // Check if an employment end report already exists
        $existingReport = AuthorityReport::where('employee_id', $employee->id)
            ->where('report_type', AuthorityReport::TYPE_EMPLOYMENT_END)
            ->whereNotIn('status', [AuthorityReport::STATUS_FAILED])
            ->exists();

        if ($existingReport) {
            $this->line("  → Report already exists for {$employee->full_name}");
            return;
        }

        // Send notification to all tenant admins
        $tenantAdmins = User::where('tenant_id', $tenant->id)
            ->whereHas('roles', function ($query) {
                $query->where('name', 'tenant_admin');
            })
            ->get();

        foreach ($tenantAdmins as $admin) {
            try {
                Notification::make()
                    ->warning()
                    ->title('Triebfahrzeugführer-Funktion läuft bald ab')
                    ->body("Die Tf-Funktion von {$employee->full_name} läuft am {$expiryDate} ab ({$daysUntilExpiry} Tage). Möchten Sie eine Beendigungs-Meldung erstellen?")
                    ->actions([
                        NotificationAction::make('create_report')
                            ->label('Meldung erstellen')
                            ->url(AuthorityReportResource::getUrl('create', [
                                'employee_id' => $employee->id,
                                'report_type' => AuthorityReport::TYPE_EMPLOYMENT_END,
                            ]))
                            ->button()
                            ->markAsRead(),
                        NotificationAction::make('dismiss')
                            ->label('Später')
                            ->close()
                            ->markAsRead(),
                    ])
                    ->persistent()
                    ->sendToDatabase($admin);

                $this->line("  → Notification sent to {$admin->name}");

            } catch (\Exception $e) {
                Log::error('Failed to send expiring function notification', [
                    'assignment_id' => $assignment->id,
                    'employee_id' => $employee->id,
                    'admin_id' => $admin->id,
                    'error' => $e->getMessage(),
                ]);
                $this->error("  → Failed to send notification to {$admin->name}: {$e->getMessage()}");
            }
        }

        Log::info('Expiring driver function notification sent', [
            'assignment_id' => $assignment->id,
            'employee_id' => $employee->id,
            'employee_name' => $employee->full_name,
            'expiry_date' => $assignment->valid_until,
            'days_until_expiry' => $daysUntilExpiry,
            'notified_admins_count' => $tenantAdmins->count(),
        ]);
    }
}
