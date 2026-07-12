<?php

namespace App\Filament\Admin\Resources\AuthorityReportSettingResource\Pages;

use App\Filament\Admin\Resources\AuthorityReportSettingResource;
use App\Models\AuthorityReportSetting;
use App\Services\PdfFormFieldExtractorService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;

class FieldMapping extends Page
{
    protected static string $resource = AuthorityReportSettingResource::class;

    protected string $view = 'filament.admin.pages.authority-report-field-mapping';

    public ?AuthorityReportSetting $setting = null;

    public string $reportType = 'employment_declaration';

    public ?string $templatePath = null;

    public array $extractedFields = [];

    public array $fieldMapping = [];

    public array $availablePlaceholders = [];

    public function mount($record, $type = 'employment_declaration'): void
    {
        $this->setting = AuthorityReportSetting::findOrFail($record);
        $this->reportType = $type;

        $this->loadExistingMapping();
        $this->loadAvailablePlaceholders();
    }

    private function loadExistingMapping(): void
    {
        $templateField = $this->reportType.'_template';
        $mappingField = $this->reportType.'_field_mapping';

        $this->templatePath = $this->setting->$templateField;
        $this->fieldMapping = $this->setting->$mappingField ?? [];

        if ($this->templatePath) {
            $fullPath = storage_path('app/private/'.$this->templatePath);
            if (file_exists($fullPath)) {
                $this->extractFieldsFromTemplate($fullPath);
            } else {
                Notification::make()
                    ->warning()
                    ->title(__('railsky.admin.authority_report_settings.field_mapping.template_not_found_title'))
                    ->body(__('railsky.admin.authority_report_settings.field_mapping.template_not_found_body', ['path' => $this->templatePath]))
                    ->persistent()
                    ->send();
            }
        } else {
            Notification::make()
                ->warning()
                ->title(__('railsky.admin.authority_report_settings.field_mapping.no_template_title'))
                ->body(__('railsky.admin.authority_report_settings.field_mapping.no_template_body'))
                ->persistent()
                ->send();
        }
    }

    private function loadAvailablePlaceholders(): void
    {
        $extractor = app(PdfFormFieldExtractorService::class);
        // Pass null to get all configured fields (tenant-wide AND function-specific)
        // For authority reports, we want to show all possible employee fields
        $this->availablePlaceholders = $extractor->getAllConfiguredPlaceholders();
    }

    private function extractFieldsFromTemplate(string $fullPath): void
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

        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('railsky.admin.authority_report_settings.field_mapping.extraction_failed_title'))
                ->body($e->getMessage())
                ->send();
        }
    }

    public function mapField(string $fieldName, string $placeholder): void
    {
        foreach ($this->extractedFields as &$field) {
            if ($field['name'] === $fieldName) {
                $field['mapped_to'] = $placeholder;
                break;
            }
        }

        $this->fieldMapping[$fieldName] = $placeholder;
    }

    public function unmapField(string $fieldName): void
    {
        foreach ($this->extractedFields as &$field) {
            if ($field['name'] === $fieldName) {
                $field['mapped_to'] = null;
                break;
            }
        }

        unset($this->fieldMapping[$fieldName]);
    }

    public function autoMap(): void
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

    public function saveMapping(): void
    {
        $mappingField = $this->reportType.'_field_mapping';
        $this->setting->$mappingField = $this->fieldMapping;
        $this->setting->save();

        Notification::make()
            ->success()
            ->title(__('railsky.admin.authority_report_settings.field_mapping.mapping_saved_title'))
            ->body(__('railsky.admin.authority_report_settings.field_mapping.mapping_saved_body'))
            ->send();
    }

    public function clearAllMappings(): void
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

    public function getTitle(): string
    {
        $titles = [
            'employment_declaration' => __('railsky.admin.authority_report_settings.actions.field_mapping_for', ['type' => __('railsky.admin.authority_report_settings.report_types.employment_declaration')]),
            'competence_check' => __('railsky.admin.authority_report_settings.actions.field_mapping_for', ['type' => __('railsky.admin.authority_report_settings.report_types.competence_check')]),
            'certificate_proof' => __('railsky.admin.authority_report_settings.actions.field_mapping_for', ['type' => __('railsky.admin.authority_report_settings.report_types.certificate_proof')]),
        ];

        return $titles[$this->reportType] ?? __('railsky.admin.authority_report_settings.field_mapping.title_default');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(__('railsky.actions.back'))
                ->icon('heroicon-o-arrow-left')
                ->url(AuthorityReportSettingResource::getUrl('index')),
        ];
    }
}
