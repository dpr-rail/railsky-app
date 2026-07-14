<?php

namespace App\Filament\Admin\Resources\RoleResource\Pages;

use App\Filament\Admin\Resources\RoleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected array $pendingPermissions = [];

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * The grouped permission CheckboxLists (permission_group_*) aren't
     * relationship-bound (see RoleResource::form()), so hydrate each one
     * from the record's current permissions, split by group.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $currentNames = $this->record->permissions->pluck('name');

        foreach (RoleResource::getPermissionGroups() as $groupKey => $group) {
            $fieldName = RoleResource::permissionFieldName($groupKey);
            $data[$fieldName] = $currentNames->intersect(array_keys($group['permissions']))->values()->all();
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        foreach (array_keys($data) as $key) {
            if (str_starts_with($key, 'permission_group_')) {
                $this->pendingPermissions = array_merge($this->pendingPermissions, $data[$key] ?? []);
                unset($data[$key]);
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->syncPermissions($this->pendingPermissions);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
