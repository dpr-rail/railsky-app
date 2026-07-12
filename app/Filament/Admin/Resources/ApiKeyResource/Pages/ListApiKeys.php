<?php

namespace App\Filament\Admin\Resources\ApiKeyResource\Pages;

use App\Filament\Admin\Resources\ApiKeyResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListApiKeys extends ListRecords
{
    protected static string $resource = ApiKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('railsky.admin.api_key.actions.create'))
                ->icon('heroicon-o-plus')
                ->modalHeading(__('railsky.admin.api_key.modals.create_heading'))
                ->modalDescription(__('railsky.admin.api_key.modals.create_description')),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            // Add statistics widgets here if needed
        ];
    }
}
