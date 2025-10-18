<?php

namespace App\Filament\SuperAdmin\Resources\SubscriptionItemResource\Pages;

use App\Filament\SuperAdmin\Resources\SubscriptionItemResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;

class ListSubscriptionItems extends ListRecords
{
    protected static string $resource = SubscriptionItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
