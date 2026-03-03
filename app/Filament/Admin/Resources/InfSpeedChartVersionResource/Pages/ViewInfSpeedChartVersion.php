<?php

namespace App\Filament\Admin\Resources\InfSpeedChartVersionResource\Pages;

use App\Filament\Admin\Resources\InfSpeedChartVersionResource;
use App\Models\InfSpeedChartVersion;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewInfSpeedChartVersion extends ViewRecord
{
    protected static string $resource = InfSpeedChartVersionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),

            // Generate action
            Actions\Action::make('generate')
                ->label(__('railsky.infrastructure.speed_chart.actions.generate'))
                ->icon('heroicon-o-cog')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading(__('railsky.infrastructure.speed_chart.actions.generate'))
                ->modalDescription(__('railsky.infrastructure.speed_chart.confirm.generate'))
                ->action(function (): void {
                    $this->record->generate(auth()->user());
                    Notification::make()
                        ->title(__('railsky.infrastructure.speed_chart.notifications.generated'))
                        ->success()
                        ->send();
                }),

            // View VzG action
            Actions\Action::make('viewChart')
                ->label(__('railsky.infrastructure.speed_chart.actions.view'))
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->visible(fn (): bool => $this->record->has_generated_data)
                ->url(fn (): string => route('filament.admin.pages.speed-chart-view', ['version_id' => $this->record->id])),

            // Activate action
            Actions\Action::make('activate')
                ->label(__('railsky.infrastructure.speed_chart.actions.activate'))
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => $this->record->status !== InfSpeedChartVersion::STATUS_ACTIVE && $this->record->has_generated_data)
                ->requiresConfirmation()
                ->modalHeading(__('railsky.infrastructure.speed_chart.actions.activate'))
                ->modalDescription(__('railsky.infrastructure.speed_chart.confirm.activate'))
                ->action(function (): void {
                    $this->record->activate();
                    Notification::make()
                        ->title(__('railsky.infrastructure.speed_chart.notifications.activated'))
                        ->success()
                        ->send();
                }),

            // Archive action
            Actions\Action::make('archive')
                ->label(__('railsky.infrastructure.speed_chart.actions.archive'))
                ->icon('heroicon-o-archive-box')
                ->color('warning')
                ->visible(fn (): bool => $this->record->status === InfSpeedChartVersion::STATUS_ACTIVE)
                ->requiresConfirmation()
                ->modalHeading(__('railsky.infrastructure.speed_chart.actions.archive'))
                ->modalDescription(__('railsky.infrastructure.speed_chart.confirm.archive'))
                ->action(function (): void {
                    $this->record->archive();
                    Notification::make()
                        ->title(__('railsky.infrastructure.speed_chart.notifications.archived'))
                        ->success()
                        ->send();
                }),

            Actions\DeleteAction::make(),
        ];
    }
}
