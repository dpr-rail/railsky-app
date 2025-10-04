<?php

namespace App\Filament\Admin\Resources\DesignThemeResource\Pages;

use App\Filament\Admin\Resources\DesignThemeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDesignTheme extends CreateRecord
{
    protected static string $resource = DesignThemeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;

        return $data;
    }
}