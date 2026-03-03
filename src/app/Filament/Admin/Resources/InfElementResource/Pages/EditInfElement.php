<?php

namespace App\Filament\Admin\Resources\InfElementResource\Pages;

use App\Filament\Admin\Resources\InfElementResource;
use App\Models\InfElementAttributeValue;
use App\Models\InfElementType;
use App\Models\InfElementTypeAttribute;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;

class EditInfElement extends EditRecord
{
    protected static string $resource = InfElementResource::class;

    /**
     * Store element attributes temporarily.
     */
    protected array $elementAttributes = [];

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * Fill the form with existing attribute values.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load existing attribute values
        $element = $this->record;
        $attributeValues = $element->attributeValues()->with('attribute')->get();

        $data['element_attributes'] = [];

        foreach ($attributeValues as $attrValue) {
            $data['element_attributes'][$attrValue->attribute_id] = $attrValue->getValue();
        }

        return $data;
    }

    /**
     * Mutate the form data before saving the record.
     * Extract element_attributes for separate processing.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Store element_attributes for afterSave, then remove from main data
        $this->elementAttributes = $data['element_attributes'] ?? [];
        unset($data['element_attributes']);

        // Validate required attributes
        $this->validateRequiredAttributes($data['element_type_id'] ?? $this->record->element_type_id);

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
     * After saving the element, update the attribute values.
     */
    protected function afterSave(): void
    {
        $element = $this->record;

        // Get existing attribute value IDs to track what to delete
        $existingAttributeIds = $element->attributeValues()->pluck('attribute_id')->toArray();
        $processedAttributeIds = [];

        foreach ($this->elementAttributes as $attributeId => $value) {
            $attribute = InfElementTypeAttribute::find($attributeId);
            if (! $attribute) {
                continue;
            }

            // Check if value is empty
            $isEmpty = $value === null || $value === '' || $value === [];

            if ($isEmpty) {
                // Delete existing value if it exists
                InfElementAttributeValue::where('element_id', $element->id)
                    ->where('attribute_id', $attributeId)
                    ->delete();
            } else {
                // Prepare value for storage based on data type
                $valueColumns = $attribute->prepareValueForStorage($value);

                // Update or create the attribute value
                InfElementAttributeValue::updateOrCreate(
                    [
                        'element_id' => $element->id,
                        'attribute_id' => $attributeId,
                    ],
                    $valueColumns
                );

                $processedAttributeIds[] = $attributeId;
            }
        }

        // Delete any attribute values that were not in the form
        // (in case the element type was changed)
        $attributeIdsToDelete = array_diff($existingAttributeIds, $processedAttributeIds);
        if (! empty($attributeIdsToDelete)) {
            InfElementAttributeValue::where('element_id', $element->id)
                ->whereIn('attribute_id', $attributeIdsToDelete)
                ->delete();
        }
    }
}
