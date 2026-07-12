<?php

namespace App\Filament\Admin\Resources\InfTrainPathOrderResource\Pages;

use App\Filament\Admin\Resources\InfTrainPathOrderResource;
use App\Filament\Admin\Resources\InfTrainPathResource;
use App\Filament\Concerns\InjectsActiveLine;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateInfTrainPathOrder extends CreateRecord
{
    use InjectsActiveLine;

    protected static string $resource = InfTrainPathOrderResource::class;

    /** Set to true when the "Speichern & Trassen erfassen" button was used. */
    public bool $redirectToTrainPaths = false;

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction(),
            Actions\Action::make('createAndAddPaths')
                ->label(__('railsky.infrastructure.train_path_order.labels.save_and_capture_paths'))
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->action(function () {
                    $this->redirectToTrainPaths = true;
                    $this->create();
                }),
            $this->getCancelFormAction(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        if ($this->redirectToTrainPaths && $record = $this->getRecord()) {
            $params = http_build_query(array_filter([
                'order_id' => $record->id,
                'railway_operator_id' => $record->railway_operator_id,
            ]));

            return InfTrainPathResource::getUrl('create').'?'.$params;
        }

        return $this->getResource()::getUrl('index');
    }
}
