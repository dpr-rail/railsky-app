<?php

namespace App\Filament\Admin\Resources\AuthorityReportResource\Pages;

use App\Filament\Admin\Resources\AuthorityReportResource;
use App\Models\AuthorityReport;
use App\Services\AuthorityReportPdfService;
use App\Services\AuthorityReportService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

class ViewAuthorityReport extends ViewRecord
{
    protected static string $resource = AuthorityReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generate_pdf')
                ->label('PDF generieren')
                ->icon('heroicon-o-document-text')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('PDF generieren')
                ->modalDescription('Möchten Sie das PDF mit dem konfigurierten Template und Feld-Mapping generieren?')
                ->action(function (AuthorityReport $record) {
                    try {
                        $pdfService = app(AuthorityReportPdfService::class);
                        $pdfPath = $pdfService->generatePdf($record, Auth::user());

                        $record->update(['pdf_path' => $pdfPath]);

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
                ->visible(fn (AuthorityReport $record) => $record->is_formal && ! $record->is_sent),

            Actions\Action::make('send')
                ->label('Absenden')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Meldung absenden')
                ->modalDescription(fn (AuthorityReport $record) => "Möchten Sie die Meldung für {$record->employee->full_name} wirklich an {$record->email_to} senden?"
                )
                ->action(function (AuthorityReport $record, AuthorityReportService $service) {
                    try {
                        $service->queueReport($record, Auth::user());

                        Notification::make()
                            ->success()
                            ->title(__('railsky.admin.authority_report.messages.send_queued_title'))
                            ->body(__('railsky.admin.authority_report.messages.send_queued_body'))
                            ->send();

                        $this->redirect($this->getResource()::getUrl('index'));
                    } catch (\Exception $e) {
                        Notification::make()
                            ->danger()
                            ->title(__('railsky.admin.authority_report.messages.send_failed_title'))
                            ->body($e->getMessage())
                            ->send();
                    }
                })
                ->visible(fn (AuthorityReport $record) => $record->canSend()),

            Actions\Action::make('download_pdf')
                ->label('PDF herunterladen')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('info')
                ->url(fn (AuthorityReport $record) => route('authority-report.download-pdf', $record))
                ->openUrlInNewTab()
                ->visible(fn (AuthorityReport $record) => $record->pdf_path && file_exists(storage_path('app/'.$record->pdf_path))),

            Actions\Action::make('view_thread')
                ->label('Konversation anzeigen')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('info')
                ->modalHeading('E-Mail Konversation')
                ->modalContent(function (AuthorityReport $record) {
                    $messages = $record->getThreadMessages();

                    return view('filament.admin.modals.authority-report-thread', [
                        'messages' => $messages,
                    ]);
                })
                ->visible(fn (AuthorityReport $record) => $record->thread_id !== null),

            Actions\EditAction::make()
                ->visible(fn (AuthorityReport $record) => ! $record->is_sent),

            Actions\DeleteAction::make()
                ->visible(fn (AuthorityReport $record) => ! $record->is_sent),
        ];
    }
}
