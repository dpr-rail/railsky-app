<?php

namespace App\Filament\Admin\Resources\InfElementResource\Pages;

use App\Filament\Admin\Resources\InfElementResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewInfElement extends ViewRecord
{
    protected static string $resource = InfElementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('inspection_timeline')
                ->label(__('railsky.inspection.timeline.heading'))
                ->icon('heroicon-o-chart-bar')
                ->url(fn (): string => static::getResource()::getUrl('inspection-timeline', ['record' => $this->record->id])),
            Actions\EditAction::make(),
        ];
    }
}
