<?php

namespace App\Filament\SuperAdmin\Resources\SubscriptionItemResource\Pages;

use App\Filament\SuperAdmin\Resources\SubscriptionItemResource;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions;

class EditSubscriptionItem extends EditRecord
{
    protected static string $resource = SubscriptionItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
