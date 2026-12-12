<?php

namespace App\Filament\Admin\Resources\InfSpeedRestrictionResource\Pages;

use App\Filament\Admin\Resources\InfSpeedRestrictionResource;
use App\Models\InfSpeedRestriction;
use Filament\Actions;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewInfSpeedRestriction extends ViewRecord
{
    protected static string $resource = InfSpeedRestrictionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),

            // Submit for approval action
            Actions\Action::make('submitForApproval')
                ->label(t('railsky.infrastructure.speed_restrictions.actions.submit_for_approval'))
                ->icon('heroicon-o-paper-airplane')
                ->color('info')
                ->visible(fn (): bool => $this->record->status === InfSpeedRestriction::STATUS_DRAFT)
                ->requiresConfirmation()
                ->modalHeading(t('railsky.infrastructure.speed_restrictions.actions.submit_for_approval'))
                ->modalDescription(t('railsky.infrastructure.speed_restrictions.confirm.submit_for_approval'))
                ->action(function (): void {
                    $this->record->submitForApproval();
                    Notification::make()
                        ->title(__('railsky.infrastructure.speed_restrictions.notifications.submitted'))
                        ->success()
                        ->send();
                }),

            // Approve action
            Actions\Action::make('approve')
                ->label(t('railsky.infrastructure.speed_restrictions.actions.approve'))
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => $this->record->status === InfSpeedRestriction::STATUS_PENDING)
                ->requiresConfirmation()
                ->modalHeading(t('railsky.infrastructure.speed_restrictions.actions.approve'))
                ->modalDescription(t('railsky.infrastructure.speed_restrictions.confirm.approve'))
                ->action(function (): void {
                    $this->record->approve(auth()->user());
                    Notification::make()
                        ->title(__('railsky.infrastructure.speed_restrictions.notifications.approved'))
                        ->success()
                        ->send();
                }),

            // Activate action
            Actions\Action::make('activate')
                ->label(t('railsky.infrastructure.speed_restrictions.actions.activate'))
                ->icon('heroicon-o-play')
                ->color('success')
                ->visible(fn (): bool => $this->record->status === InfSpeedRestriction::STATUS_APPROVED)
                ->requiresConfirmation()
                ->modalHeading(t('railsky.infrastructure.speed_restrictions.actions.activate'))
                ->modalDescription(t('railsky.infrastructure.speed_restrictions.confirm.activate'))
                ->action(function (): void {
                    $this->record->activate();
                    Notification::make()
                        ->title(__('railsky.infrastructure.speed_restrictions.notifications.activated'))
                        ->success()
                        ->send();
                }),

            // Lift action
            Actions\Action::make('lift')
                ->label(t('railsky.infrastructure.speed_restrictions.actions.lift'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (): bool => $this->record->status === InfSpeedRestriction::STATUS_ACTIVE)
                ->form([
                    Textarea::make('lift_reason')
                        ->label(t('railsky.infrastructure.speed_restrictions.labels.lift_reason'))
                        ->required()
                        ->rows(3),
                ])
                ->modalHeading(t('railsky.infrastructure.speed_restrictions.actions.lift'))
                ->action(function (array $data): void {
                    $this->record->lift(auth()->user(), $data['lift_reason']);
                    Notification::make()
                        ->title(__('railsky.infrastructure.speed_restrictions.notifications.lifted'))
                        ->success()
                        ->send();
                }),

            Actions\DeleteAction::make(),
        ];
    }
}
