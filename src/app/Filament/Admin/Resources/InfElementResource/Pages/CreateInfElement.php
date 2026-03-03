<?php

namespace App\Filament\Admin\Resources\InfElementResource\Pages;

use App\Filament\Admin\Resources\InfElementResource;
use App\Models\InfElementAttributeValue;
use App\Models\InfElementType;
use App\Models\InfElementTypeAttribute;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;

class CreateInfElement extends CreateRecord
{
    protected static string $resource = InfElementResource::class;

    /**
     * Mutate the form data before creating the record.
     * Extract element_attributes for separate processing.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Store element_attributes for afterCreate, then remove from main data
        $this->elementAttributes = $data['element_attributes'] ?? [];
        unset($data['element_attributes']);

        // Validate required attributes
        $this->validateRequiredAttributes($data['element_type_id'] ?? null);

        return $data;
    }

    /**
     * Validate that all required attributes have values.
     *
     * @throws Halt
     */
    protected function validateRequiredAttributes(?int $elementTypeId): void
    {
        if (! $elementTypeId) {
            return;
        }

        $elementType = InfElementType::with('typeAttributes')->find($elementTypeId);
        if (! $elementType) {
            return;
        }

        $allAttributes = $elementType->getAllAttributes();
        $missingFields = [];

        foreach ($allAttributes as $attribute) {
            if ($attribute->is_required) {
                // Form data uses string keys, so check both string and int keys
                $key = (string) $attribute->id;
                $value = $this->elementAttributes[$key] ?? $this->elementAttributes[$attribute->id] ?? null;

                // Check if value is empty (null, empty string, or empty array)
                $isEmpty = $value === null || $value === '' || (is_array($value) && empty($value));

                if ($isEmpty) {
                    $missingFields[] = $attribute->label;
                }
            }
        }

        if (! empty($missingFields)) {
            Notification::make()
                ->danger()
                ->title(__('railsky.validation.required_attributes_missing'))
                ->body(implode(', ', $missingFields))
                ->persistent()
                ->send();

            throw new Halt;
        }
    }

    /**
     * Store element attributes temporarily.
     */
    protected array $elementAttributes = [];

    /**
     * After creating the element, save the attribute values.
     */
    protected function afterCreate(): void
    {
        if (empty($this->elementAttributes)) {
            return;
        }

        $element = $this->record;

        foreach ($this->elementAttributes as $attributeId => $value) {
            // Skip empty values (only save if user entered something)
            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $attribute = InfElementTypeAttribute::find($attributeId);
            if (! $attribute) {
                continue;
            }

            // Prepare value for storage based on data type
            $valueColumns = $attribute->prepareValueForStorage($value);

            InfElementAttributeValue::create([
                'element_id' => $element->id,
                'attribute_id' => $attributeId,
                ...$valueColumns,
            ]);
        }
    }
}
