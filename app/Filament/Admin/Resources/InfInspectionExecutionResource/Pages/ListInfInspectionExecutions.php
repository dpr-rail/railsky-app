<?php

namespace App\Filament\Admin\Resources\InfInspectionExecutionResource\Pages;

use App\Filament\Admin\Resources\InfInspectionExecutionResource;
use App\Services\InfInspectionGeneratorService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListInfInspectionExecutions extends ListRecords
{
    protected static string $resource = InfInspectionExecutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generate')
                ->label(__('railsky.actions.generate_inspections'))
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(function () {
                    $result = app(InfInspectionGeneratorService::class)->generateDueInspections();
                    Notification::make()
                        ->success()
                        ->title(__('railsky.actions.generate_inspections'))
                        ->body(__('railsky.actions.generate_inspections_result', ['generated' => $result['generated'], 'skipped' => $result['skipped']]))
                        ->send();
                }),
        ];
    }
}
