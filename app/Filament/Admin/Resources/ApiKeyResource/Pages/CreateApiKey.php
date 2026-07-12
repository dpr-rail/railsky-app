<?php

namespace App\Filament\Admin\Resources\ApiKeyResource\Pages;

use App\Filament\Admin\Resources\ApiKeyResource;
use App\Models\ApiKey;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateApiKey extends CreateRecord
{
    protected static string $resource = ApiKeyResource::class;

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Add tenant_id and created_by_user_id
        $data['tenant_id'] = current_tenant()->id;
        $data['created_by_user_id'] = auth()->id();

        return $data;
    }

    protected function handleRecordCreation(array $data): ApiKey
    {
        // Generate API key using model method
        $result = ApiKey::generate(
            tenantId: $data['tenant_id'],
            createdByUserId: $data['created_by_user_id'],
            name: $data['name'],
            allowedModules: $data['allowed_modules'] ?? [],
            permissions: $data['permissions'] ?? ['read', 'write'],
            ipWhitelist: $data['ip_whitelist'] ?? null,
            rateLimit: $data['rate_limit'] ?? 1000,
            expiresAt: $data['expires_at'] ? new \DateTime($data['expires_at']) : null,
            notes: $data['notes'] ?? null
        );

        // Store plain text key in session for display
        session()->flash('api_key_plain_text', $result['plain_text_key']);

        return $result['api_key'];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotification(): ?Notification
    {
        $plainTextKey = session('api_key_plain_text');

        return Notification::make()
            ->success()
            ->title(__('railsky.admin.api_key.messages.created_title'))
            ->body(__('railsky.admin.api_key.messages.created_body', ['key' => $plainTextKey]))
            ->persistent()
            ->duration(null); // Never auto-dismiss
        // Note: Notification actions removed - copy button available on view page
    }
}
