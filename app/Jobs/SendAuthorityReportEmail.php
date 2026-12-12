<?php

namespace App\Jobs;

use App\Models\AuthorityReport;
use App\Models\Settings;
use App\Services\AuthorityEmailService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendAuthorityReportEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted
     */
    public $tries = 3;

    /**
     * The number of seconds to wait before retrying
     */
    public $backoff = [300, 900, 2700]; // 5 minutes, 15 minutes, 45 minutes

    /**
     * Create a new job instance
     */
    public function __construct(
        public AuthorityReport $report
    ) {}

    /**
     * Execute the job
     */
    public function handle(AuthorityEmailService $emailService): void
    {
        try {
            Log::info('Sending authority report email', [
                'report_id' => $this->report->id,
                'report_type' => $this->report->report_type,
                'employee_id' => $this->report->employee_id,
                'attempt' => $this->attempts(),
            ]);

            // Send email
            $emailService->sendReport($this->report);

            // Mark as sent
            $this->report->markAsSent();

            Log::info('Authority report email sent successfully', [
                'report_id' => $this->report->id,
                'sent_at' => $this->report->sent_at,
            ]);

            // Notify user of success
            $this->notifySuccess();

        } catch (\Exception $e) {
            Log::error('Failed to send authority report email', [
                'report_id' => $this->report->id,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);

            // Mark as failed
            $this->report->markAsFailed($e->getMessage());
            $this->report->increment('retry_count');
            $this->report->update(['last_retry_at' => now()]);

            // Re-throw to trigger retry
            throw $e;
        }
    }

    /**
     * Handle a job failure
     */
    public function failed(\Throwable $exception): void
    {
        Log::critical('Authority report email failed after all retries', [
            'report_id' => $this->report->id,
            'error' => $exception->getMessage(),
            'total_attempts' => $this->attempts(),
        ]);

        // Update final status
        $this->report->update([
            'status' => AuthorityReport::STATUS_FAILED,
            'error_message' => "Failed after {$this->attempts()} attempts: ".$exception->getMessage(),
        ]);

        // Notify admins
        $this->notifyFailure($exception);
    }

    /**
     * Notify user of successful sending
     */
    private function notifySuccess(): void
    {
        if ($this->report->sentByUser) {
            Notification::make()
                ->success()
                ->title(__('railsky.admin.authority_report.messages.email_sent_title'))
                ->body(__('railsky.admin.authority_report.messages.email_sent_body', [
                    'employee' => $this->report->employee->full_name,
                    'email' => $this->report->email_to,
                ]))
                ->sendToDatabase($this->report->sentByUser);
        }
    }

    /**
     * Notify admins of failure
     */
    private function notifyFailure(\Throwable $exception): void
    {
        // Get all admins
        $admins = Settings::current()->users()
            ->where('user_type', 'admin')
            ->get();

        foreach ($admins as $admin) {
            Notification::make()
                ->danger()
                ->title(__('railsky.admin.authority_report.messages.email_failed_title'))
                ->body(__('railsky.admin.authority_report.messages.email_failed_body', [
                    'id' => $this->report->id,
                    'employee' => $this->report->employee->full_name,
                    'error' => $exception->getMessage(),
                ]))
                ->actions([
                    Action::make('view')
                        ->label('Meldung ansehen')
                        ->url(route('filament.admin.resources.authority-reports.view', ['record' => $this->report->id])),
                ])
                ->persistent()
                ->sendToDatabase($admin);
        }
    }
}
