<?php

namespace App\Filament\SuperAdmin\Resources\PriceChangeResource\Pages;

use App\Filament\SuperAdmin\Resources\PriceChangeResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreatePriceChange extends CreateRecord
{
    protected static string $resource = PriceChangeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = Auth::id();

        return $data;
    }
}
