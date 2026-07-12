<?php

namespace App\Livewire\Admin;

use App\Models\AuthorityReportSetting;
use App\Services\PdfFormFieldExtractorService;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Livewire\Component;
use Livewire\WithFileUploads;

class AuthorityReportFieldMapping extends Component implements HasForms
{
    use InteractsWithForms;
    use WithFileUploads;

    public string $reportType = 'employment_declaration';

    public ?string $templatePath = null;

    public array $extractedFields = [];

    public array $fieldMapping = [];

    public array $availablePlaceholders = [];

    public ?int $settingId = null;

    public function mount(?int $settingId = null, string $reportType = 'employment_declaration')
    {
        $this->settingId = $settingId;
        $this->reportType = $reportType;

        // Load existing mapping if available
        if ($settingId) {
            $setting = AuthorityReportSetting::find($settingId);
            if ($setting) {
                $this->loadExistingMapping($setting);
            }
        }

        // Get available placeholders
        // For authority reports, use getAllConfiguredPlaceholders() to show ALL configured fields
        // (both tenant-wide and function-specific)
        $extractor = app(PdfFormFieldExtractorService::class);
        $this->availablePlaceholders = $extractor->getAllConfiguredPlaceholders();
    }

    private function loadExistingMapping(AuthorityReportSetting $setting)
    {
        $templateField = $this->reportType.'_template';
        $mappingField = $this->reportType.'_field_mapping';

        $this->templatePath = $setting->$templateField;
        $this->fieldMapping = $setting->$mappingField ?? [];

        // Extract fields from template if it exists
        if ($this->templatePath) {
            $fullPath = storage_path('app/private/'.$this->templatePath);
            if (file_exists($fullPath)) {
                $this->extractFieldsFromTemplate($fullPath);
            }
        }
    }

    public function extractFieldsFromUpload($filePath)
    {
        if ($filePath) {
            $fullPath = storage_path('app/private/'.$filePath);
            $this->extractFieldsFromTemplate($fullPath);
            $this->templatePath = $filePath;
        }
    }

    private function extractFieldsFromTemplate(string $fullPath)
    {
        try {
            $extractor = app(PdfFormFieldExtractorService::class);
            $fieldNames = $extractor->extractFieldNames($fullPath);

            $this->extractedFields = [];
            foreach ($fieldNames as $fieldName) {
                $this->extractedFields[] = [
                    'name' => $fieldName,
                    'mapped_to' => $this->fieldMapping[$fieldName] ?? null,
                ];
            }

            if (empty($this->extractedFields)) {
                Notification::make()
                    ->warning()
                    ->title(__('railsky.admin.authority_report_settings.field_mapping.no_fields_title'))
                    ->body(__('railsky.admin.authority_report_settings.field_mapping.no_fields_body'))
                    ->send();
            } else {
                Notification::make()
                    ->success()
                    ->title(__('railsky.admin.authority_report_settings.field_mapping.fields_extracted_title'))
                    ->body(__('railsky.admin.authority_report_settings.field_mapping.fields_found_count', ['count' => count($this->extractedFields)]))
                    ->send();
            }

        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('railsky.admin.authority_report_settings.field_mapping.extraction_failed_title'))
                ->body($e->getMessage())
                ->send();
        }
    }

    public function mapField(string $fieldName, string $placeholder)
    {
        // Support multiple placeholders - store as array
        // Placeholder format: @{{category.key}} (e.g., @{{employee.first_name}})
        // Multiple placeholders are concatenated with space when filling PDF
        $currentMapping = $this->fieldMapping[$fieldName] ?? [];

        // If current mapping is a string (old format), convert to array
        if (is_string($currentMapping)) {
            $currentMapping = [$currentMapping];
        }

        // Add new placeholder if not already present
        if (! in_array($placeholder, $currentMapping)) {
            $currentMapping[] = $placeholder;
        }

        // Update mapping
        foreach ($this->extractedFields as &$field) {
            if ($field['name'] === $fieldName) {
                $field['mapped_to'] = $currentMapping;
                break;
            }
        }

        // Update the mapping array
        $this->fieldMapping[$fieldName] = $currentMapping;

        Notification::make()
            ->success()
            ->title(__('railsky.admin.authority_report_settings.field_mapping.placeholder_added_title'))
            ->body(__('railsky.admin.authority_report_settings.field_mapping.placeholder_added_body', ['placeholder' => $placeholder, 'field' => $fieldName]))
            ->send();
    }

    public function mapFieldFromDropdown(string $fieldName, string $placeholder)
    {
        if (empty($placeholder)) {
            return;
        }

        $this->mapField($fieldName, $placeholder);
    }

    public function removePlaceholderFromField(string $fieldName, string $placeholder)
    {
        $currentMapping = $this->fieldMapping[$fieldName] ?? [];

        // If current mapping is a string, convert to array
        if (is_string($currentMapping)) {
            $currentMapping = [$currentMapping];
        }

        // Remove the placeholder
        $currentMapping = array_values(array_filter($currentMapping, fn ($p) => $p !== $placeholder));

        // Update mapping
        foreach ($this->extractedFields as &$field) {
            if ($field['name'] === $fieldName) {
                $field['mapped_to'] = ! empty($currentMapping) ? $currentMapping : null;
                break;
            }
        }

        // Update the mapping array
        if (empty($currentMapping)) {
            unset($this->fieldMapping[$fieldName]);
        } else {
            $this->fieldMapping[$fieldName] = $currentMapping;
        }

        Notification::make()
            ->info()
            ->title(__('railsky.admin.authority_report_settings.field_mapping.placeholder_removed_title'))
            ->body(__('railsky.admin.authority_report_settings.field_mapping.placeholder_removed_body', ['placeholder' => $placeholder, 'field' => $fieldName]))
            ->send();
    }

    public function unmapField(string $fieldName)
    {
        // Remove mapping
        foreach ($this->extractedFields as &$field) {
            if ($field['name'] === $fieldName) {
                $field['mapped_to'] = null;
                break;
            }
        }

        unset($this->fieldMapping[$fieldName]);

        Notification::make()
            ->info()
            ->title(__('railsky.admin.authority_report_settings.field_mapping.mapping_removed_title'))
            ->body(__('railsky.admin.authority_report_settings.field_mapping.mapping_removed_body', ['field' => $fieldName]))
            ->send();
    }

    public function autoMap()
    {
        $extractor = app(PdfFormFieldExtractorService::class);
        $suggestedMapping = $extractor->generateExampleMapping(
            array_column($this->extractedFields, 'name')
        );

        foreach ($this->extractedFields as &$field) {
            if (isset($suggestedMapping[$field['name']])) {
                $field['mapped_to'] = $suggestedMapping[$field['name']];
                $this->fieldMapping[$field['name']] = $suggestedMapping[$field['name']];
            }
        }

        Notification::make()
            ->success()
            ->title(__('railsky.admin.authority_report_settings.field_mapping.automap_complete_title'))
            ->body(__('railsky.admin.authority_report_settings.field_mapping.automap_complete_body'))
            ->send();
    }

    public function saveMapping()
    {
        if (! $this->settingId) {
            Notification::make()
                ->danger()
                ->title(__('railsky.notifications.error'))
                ->body(__('railsky.admin.authority_report_settings.field_mapping.no_setting_id_body'))
                ->send();

            return;
        }

        $setting = AuthorityReportSetting::find($this->settingId);
        if (! $setting) {
            Notification::make()
                ->danger()
                ->title(__('railsky.notifications.error'))
                ->body(__('railsky.admin.authority_report_settings.field_mapping.setting_not_found_body'))
                ->send();

            return;
        }

        // Save mapping
        $mappingField = $this->reportType.'_field_mapping';
        $setting->$mappingField = $this->fieldMapping;
        $setting->save();

        Notification::make()
            ->success()
            ->title(__('railsky.admin.authority_report_settings.field_mapping.mapping_saved_title'))
            ->body(__('railsky.admin.authority_report_settings.field_mapping.mapping_saved_body'))
            ->send();

        // Emit event to parent component
        $this->dispatch('mapping-saved');
    }

    public function clearAllMappings()
    {
        foreach ($this->extractedFields as &$field) {
            $field['mapped_to'] = null;
        }

        $this->fieldMapping = [];

        Notification::make()
            ->warning()
            ->title(__('railsky.admin.authority_report_settings.field_mapping.mappings_cleared_title'))
            ->body(__('railsky.admin.authority_report_settings.field_mapping.mappings_cleared_body'))
            ->send();
    }

    public function render()
    {
        // Extract field names grouped by page for the current template
        $fieldNamesByPage = [];
        $allFieldNames = [];

        if ($this->templatePath) {
            $fullPath = storage_path('app/private/'.$this->templatePath);
            if (file_exists($fullPath)) {
                $extractor = app(\App\Services\PdfFormFieldExtractorService::class);
                $fieldNamesByPage = $extractor->extractFieldNamesByPage($fullPath);

                // Remove duplicate field names on each page (radiobuttons can have same name)
                foreach ($fieldNamesByPage as $page => $fields) {
                    $fieldNamesByPage[$page] = array_values(array_unique($fields));
                }

                // Also get flat list of all field names for backward compatibility
                $allFieldNames = $extractor->extractFieldNames($fullPath);
            }
        }

        return view('livewire.admin.authority-report-field-mapping-new', [
            'fieldNamesByPage' => $fieldNamesByPage,
            'allFieldNames' => $allFieldNames,
        ]);
    }
}
