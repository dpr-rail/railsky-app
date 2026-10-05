<?php

namespace App\Filament\Admin\Resources\InfTrainPathResource\Pages;

use App\Filament\Admin\Resources\InfTrainPathOrderResource;
use App\Filament\Admin\Resources\InfTrainPathResource;
use App\Models\InfTrainPathOrder;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewInfTrainPath extends ViewRecord
{
    protected static string $resource = InfTrainPathResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return InfTrainPathResource::hydrateFormDataFromRecord($this->getRecord(), $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back_to_order')
                ->label(t('railsky.infrastructure.train_path.labels.back_to_order'))
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->visible(fn () => (bool) $this->getRecord()->order_id)
                ->url(fn () => InfTrainPathOrderResource::getUrl('edit', ['record' => $this->getRecord()->order_id])),

            // Editing is only possible while the parent order is still open — otherwise
            // this view page is the only way to see the train path at all.
            Actions\EditAction::make()
                ->visible(function () {
                    $record = $this->getRecord();
                    $order = $record->order_id ? InfTrainPathOrder::find($record->order_id) : null;

                    return ! $order || ! in_array($order->status, [
                        InfTrainPathOrder::STATUS_CONFIRMED,
                        InfTrainPathOrder::STATUS_REJECTED,
                        InfTrainPathOrder::STATUS_CANCELLED,
                    ]);
                }),
        ];
    }
}
