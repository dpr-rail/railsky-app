<?php

namespace App\Filament\SuperAdmin\Resources\SubscriptionItemResource\Pages;

use App\Filament\SuperAdmin\Resources\SubscriptionItemResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions;

class ViewSubscriptionItem extends ViewRecord
{
    protected static string $resource = SubscriptionItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
