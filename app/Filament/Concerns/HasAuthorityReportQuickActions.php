<?php

namespace App\Filament\Concerns;

use App\Filament\Admin\Resources\AuthorityReportResource;
use App\Models\AuthorityReport;
use App\Services\AuthorityReportPdfService;
use App\Services\AuthorityReportService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * PDF-generate/download and send-now quick actions for an AuthorityReport, without leaving the
 * current page. Originally built for the onboarding wizard's post-submit confirmation screen
 * (a single fixed report) and reused by EmployeeOverview's per-function "Behördenmeldung" section
 * (one of potentially several reports, identified per row) — the consuming class resolves which
 * report a given action call applies to via getAuthorityReportForQuickAction().
 */
trait HasAuthorityReportQuickActions
{
    /**
     * @param  array<string, mixed>  $arguments  arguments passed via mountAction(), e.g. ['recordId' => $id]
     */
    abstract protected function getAuthorityReportForQuickAction(array $arguments): ?AuthorityReport;

    public function generatePdfAction(): Action
    {
        return Action::make('generate_pdf')
            ->label(t('onboarding.confirmation.generate_pdf'))
            ->icon('heroicon-o-document-text')
            ->color('info')
            ->requiresConfirmation()
            // Generating writes pdf_path onto the report, so gate it like an edit — same
            // Spatie "update_authority_report" permission the standalone Resource enforces.
            ->authorize(fn (array $arguments): bool => ($report = $this->getAuthorityReportForQuickAction($arguments)) && AuthorityReportResource::canEdit($report))
            ->authorizationNotification()
            ->authorizationMessage(t('railsky.messages.access_denied'))
            ->action(function (array $arguments) {
                $report = $this->getAuthorityReportForQuickAction($arguments);

                if (! $report) {
                    return;
                }

                try {
                    $pdfPath = app(AuthorityReportPdfService::class)->generatePdf($report, Auth::user());
                    $report->update(['pdf_path' => $pdfPath]);
                    $report->refresh();

                    Notification::make()
                        ->success()
                        ->title(__('railsky.admin.authority_report.messages.pdf_generated_title'))
                        ->body(__('railsky.admin.authority_report.messages.pdf_generated_body'))
                        ->send();
                } catch (\Exception $e) {
                    Notification::make()
                        ->danger()
                        ->title(__('railsky.admin.authority_report.messages.pdf_failed_title'))
                        ->body($e->getMessage())
                        ->send();
                }
            })
            ->visible(fn (array $arguments) => ($report = $this->getAuthorityReportForQuickAction($arguments))
                && $report->is_formal && ! $report->is_sent);
    }

    public function downloadPdfAction(): Action
    {
        return Action::make('download_pdf')
            ->label(t('onboarding.confirmation.download_pdf'))
            ->icon('heroicon-o-arrow-down-tray')
            ->color('info')
            ->authorize(fn (array $arguments): bool => ($report = $this->getAuthorityReportForQuickAction($arguments)) && AuthorityReportResource::canView($report))
            ->authorizationNotification()
            ->authorizationMessage(t('railsky.messages.access_denied'))
            ->url(function (array $arguments) {
                $report = $this->getAuthorityReportForQuickAction($arguments);

                return $report ? route('authority-report.download-pdf', $report) : null;
            })
            ->openUrlInNewTab()
            ->visible(function (array $arguments) {
                $report = $this->getAuthorityReportForQuickAction($arguments);

                return $report && $report->pdf_path && file_exists(storage_path('app/'.$report->pdf_path));
            });
    }

    public function sendNowAction(): Action
    {
        return Action::make('send_now')
            ->label(t('onboarding.confirmation.send_now'))
            ->icon('heroicon-o-paper-airplane')
            ->color('success')
            ->requiresConfirmation()
            ->authorize(fn (array $arguments): bool => ($report = $this->getAuthorityReportForQuickAction($arguments)) && AuthorityReportResource::canEdit($report))
            ->authorizationNotification()
            ->authorizationMessage(t('railsky.messages.access_denied'))
            ->modalHeading(t('onboarding.confirmation.send_now_heading'))
            ->modalDescription(fn (array $arguments) => t('onboarding.confirmation.send_now_description', [
                'email' => $this->getAuthorityReportForQuickAction($arguments)?->email_to,
            ]))
            ->action(function (array $arguments, AuthorityReportService $service) {
                $report = $this->getAuthorityReportForQuickAction($arguments);

                if (! $report) {
                    return;
                }

                try {
                    $service->queueReport($report, Auth::user());
                    $report->refresh();

                    Notification::make()
                        ->success()
                        ->title(__('railsky.admin.authority_report.messages.send_queued_title'))
                        ->body(__('railsky.admin.authority_report.messages.send_queued_body'))
                        ->send();
                } catch (\Exception $e) {
                    Notification::make()
                        ->danger()
                        ->title(__('railsky.admin.authority_report.messages.send_failed_title'))
                        ->body($e->getMessage())
                        ->send();
                }
            })
            ->visible(fn (array $arguments) => $this->getAuthorityReportForQuickAction($arguments)?->canSend() ?? false);
    }
}
