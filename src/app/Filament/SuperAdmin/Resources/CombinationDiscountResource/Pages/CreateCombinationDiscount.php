<?php

namespace App\Filament\SuperAdmin\Resources\CombinationDiscountResource\Pages;

use App\Filament\SuperAdmin\Resources\CombinationDiscountResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCombinationDiscount extends CreateRecord
{
    protected static string $resource = CombinationDiscountResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Extract module_codes and save them separately
        $moduleCodes = $data['module_codes'] ?? [];
        unset($data['module_codes']);

        // Store for after create hook
        $this->moduleCodes = $moduleCodes;

        return $data;
    }

    protected function afterCreate(): void
    {
        // Attach modules to the discount
        if (isset($this->moduleCodes) && ! empty($this->moduleCodes)) {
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
