<?php

namespace App\Filament\Admin\Resources\InfIntegrationClientResource\Pages;

use App\Filament\Admin\Resources\InfIntegrationClientResource;
use App\Models\InfIntegrationClient;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateInfIntegrationClient extends CreateRecord
{
    protected static string $resource = InfIntegrationClientResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        [$client, $plain] = InfIntegrationClient::issue($data['name'], $data['abilities'] ?? ['occupancy:write']);
        $client->update(['is_active' => $data['is_active'] ?? true]);

        // The plain token exists only now; only its hash is stored.
        Notification::make()->success()->persistent()
            ->title(__('railsky.infrastructure.pricing.messages.token_created', ['token' => $plain]))
            ->send();

        return $client;
    }
}
