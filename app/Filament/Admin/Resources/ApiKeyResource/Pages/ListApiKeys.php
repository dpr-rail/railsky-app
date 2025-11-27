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
                ->label('Create API Key')
                ->icon('heroicon-o-plus')
                ->modalHeading('Create New API Key')
                ->modalDescription('Generate a new API key for third-party integrations. The key will only be shown once.'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            // Add statistics widgets here if needed
        ];
    }
}
