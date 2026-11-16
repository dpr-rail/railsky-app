<?php

namespace App\Filament\Admin\Resources\InfServiceOrderResource\Pages;

use App\Filament\Admin\Resources\InfServiceOrderResource;
use App\Services\ServiceOrderService;
use Filament\Resources\Pages\CreateRecord;

class CreateInfServiceOrder extends CreateRecord
{
    protected static string $resource = InfServiceOrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by_id'] = auth()->id();
        $data['requested_at'] = now();

        return $data;
    }

    protected function afterCreate(): void
    {
        $service = app(ServiceOrderService::class);
        $service->checkConflicts($this->getRecord());
        $service->recalculate($this->getRecord(), auth()->id());
    }
}
