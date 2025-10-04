<?php

namespace App\Filament\Admin\Resources\TenantUserResource\Pages;

use App\Filament\Admin\Resources\TenantUserResource;
use App\Models\Employee;
use Filament\Resources\Pages\CreateRecord;

class CreateTenantUser extends CreateRecord
{
    protected static string $resource = TenantUserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;
        return $data;
    }

    protected function afterCreate(): void
    {
        $user = $this->record;

        // Automatisch einen Employee-Datensatz für jeden neuen User erstellen
        Employee::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'employee_number' => 'USR' . str_pad($user->id, 6, '0', STR_PAD_LEFT),
            'first_name' => explode(' ', $user->name)[0] ?? $user->name,
            'last_name' => explode(' ', $user->name, 2)[1] ?? 'N/A',
            'email' => $user->email,
            'entry_date' => now(),
            'employment_type' => 'administrative',
            'contract_type' => 'permanent',
            'status' => 'active',
            'position' => $user->user_type === 'tenant_admin' ? 'System Administrator' : 'System User',
            'department' => 'Administration',
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}