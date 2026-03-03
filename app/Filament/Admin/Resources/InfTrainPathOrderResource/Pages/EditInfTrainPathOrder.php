<?php

namespace App\Filament\Admin\Resources\InfTrainPathOrderResource\Pages;

use App\Filament\Admin\Resources\InfTrainPathOrderResource;
use App\Filament\Admin\Resources\InfTrainPathResource;
use App\Filament\Concerns\InjectsActiveLine;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfTrainPathOrder extends EditRecord
{
    use InjectsActiveLine;

    protected static string $resource = InfTrainPathOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('addTrainPaths')
                ->label('Trassen erfassen')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->action(function () {
                    $record = $this->getRecord();
                    $params = http_build_query(array_filter([
                        'order_id' => $record->id,
                        'railway_operator_id' => $record->railway_operator_id,
                    ]));
                    $this->redirect(InfTrainPathResource::getUrl('create').'?'.$params);
                }),
            Actions\DeleteAction::make(),
        ];
    }
}
