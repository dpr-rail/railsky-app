<?php

namespace App\Filament\SuperAdmin\Resources\CombinationDiscountResource\Pages;

use App\Filament\SuperAdmin\Resources\CombinationDiscountResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCombinationDiscount extends EditRecord
{
    protected static string $resource = CombinationDiscountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load associated module codes for editing
        $data['module_codes'] = $this->record->modules->pluck('code')->toArray();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Extract module_codes and save them separately
        $moduleCodes = $data['module_codes'] ?? [];
        unset($data['module_codes']);

        // Store for after save hook
        $this->moduleCodes = $moduleCodes;

        return $data;
    }

    protected function afterSave(): void
    {
        // Sync modules with the discount
        if (isset($this->moduleCodes)) {
            // Delete existing associations
            \DB::table('combination_discount_modules')
                ->where('combination_discount_id', $this->record->id)
                ->delete();

            // Create new associations
            foreach ($this->moduleCodes as $moduleCode) {
                \DB::table('combination_discount_modules')->insert([
                    'combination_discount_id' => $this->record->id,
                    'module_code' => $moduleCode,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
