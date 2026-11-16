<?php

namespace App\Filament\Admin\Resources\InfDistanceTableResource\Pages;

use App\Filament\Admin\Resources\InfDistanceTableResource;
use App\Services\PriceSheet\PriceSheetService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditInfDistanceTable extends EditRecord
{
    protected static string $resource = InfDistanceTableResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generate')
                ->label(__('railsky.infrastructure.pricing.messages.generate_distances'))
                ->icon('heroicon-o-calculator')
                ->visible(fn () => (bool) $this->getRecord()->line_id)
                ->requiresConfirmation()
                ->action(function () {
                    $count = app(PriceSheetService::class)->generateDistances($this->getRecord());
                    Notification::make()->success()->title(__('railsky.infrastructure.pricing.messages.distance_generated', ['count' => $count]))->send();
                    $this->fillForm();
                }),
            Actions\DeleteAction::make(),
        ];
    }
}
