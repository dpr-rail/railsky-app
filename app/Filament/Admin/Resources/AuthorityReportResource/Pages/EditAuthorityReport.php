<?php

namespace App\Filament\Admin\Resources\AuthorityReportResource\Pages;

use App\Filament\Admin\Resources\AuthorityReportResource;
use App\Models\AuthorityReport;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditAuthorityReport extends EditRecord
{
    protected static string $resource = AuthorityReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),

            Actions\DeleteAction::make()
                ->visible(fn (AuthorityReport $record) => ! $record->is_sent),
        ];
    }

    protected function beforeSave(): void
    {
        // Prevent editing if already sent
        if ($this->record->is_sent) {
            Notification::make()
                ->danger()
                ->title(__('railsky.admin.authority_report.messages.edit_blocked_title'))
                ->body(__('railsky.admin.authority_report.messages.edit_blocked_body'))
                ->send();

            $this->halt();
        }
    }

    protected function afterSave(): void
    {
        Notification::make()
            ->success()
            ->title(__('railsky.admin.authority_report.messages.updated_title'))
            ->body(__('railsky.admin.authority_report.messages.updated_body'))
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
