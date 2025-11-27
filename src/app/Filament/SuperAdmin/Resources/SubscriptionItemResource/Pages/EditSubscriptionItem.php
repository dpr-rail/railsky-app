<?php

namespace App\Filament\SuperAdmin\Resources\SubscriptionItemResource\Pages;

use App\Filament\SuperAdmin\Resources\SubscriptionItemResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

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
