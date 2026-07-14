<?php

namespace App\Filament\Admin\Resources\RoleResource\Pages;

use App\Filament\Admin\Resources\RoleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    protected array $pendingPermissions = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Ensure guard_name is set
        $data['guard_name'] = 'web';

        // The grouped permission CheckboxLists (permission_group_*) aren't
        // relationship-bound (see RoleResource::form() — multiple
        // CheckboxList::relationship() fields on the same "permissions"
        // relation would clobber each other via sync()). Collect them here,
        // strip them from $data, and sync once in afterCreate().
        foreach (array_keys($data) as $key) {
            if (str_starts_with($key, 'permission_group_')) {
                $this->pendingPermissions = array_merge($this->pendingPermissions, $data[$key] ?? []);
                unset($data[$key]);
            }
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->syncPermissions($this->pendingPermissions);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
