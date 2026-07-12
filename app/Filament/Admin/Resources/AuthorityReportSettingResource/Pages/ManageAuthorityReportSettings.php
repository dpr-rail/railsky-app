<?php

namespace App\Filament\Admin\Resources\AuthorityReportSettingResource\Pages;

use App\Filament\Admin\Resources\AuthorityReportSettingResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageAuthorityReportSettings extends ManageRecords
{
    protected static string $resource = AuthorityReportSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('railsky.admin.authority_report_settings.actions.create_settings'))
                ->mutateFormDataUsing(function (array $data): array {

                    return $data;
                })
                ->visible(fn () => ! $this->getTableQuery()->exists()),
        ];
    }

    public function getTitle(): string
    {
        return __('railsky.admin.authority_report_settings.navigation_label');
    }

    public function getHeading(): string
    {
        return __('railsky.admin.authority_report_settings.navigation_label');
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }

    /**
     * Get table actions for each setting record
     */
    protected function getTableActions(): array
    {
        return [
            Actions\EditAction::make(),

            Actions\Action::make('configure_employment_mapping')
                ->label(__('railsky.admin.authority_report_settings.actions.field_mapping_for', ['type' => __('railsky.admin.authority_report_settings.report_types.employment_declaration')]))
                ->icon('heroicon-o-arrows-right-left')
                ->color('info')
                ->visible(fn ($record) => ! empty($record->employment_declaration_template))
                ->modalHeading(__('railsky.admin.authority_report_settings.modals.configure_field_mapping_for', ['type' => __('railsky.admin.authority_report_settings.report_types.employment_declaration')]))
                ->modalWidth('7xl')
                ->modalContent(fn ($record) => view('livewire.admin.authority-report-field-mapping', [
                    'settingId' => $record->id,
                    'reportType' => 'employment_declaration',
                ])),

            Actions\Action::make('configure_competence_mapping')
                ->label(__('railsky.admin.authority_report_settings.actions.field_mapping_for', ['type' => __('railsky.admin.authority_report_settings.report_types.competence_check')]))
                ->icon('heroicon-o-arrows-right-left')
                ->color('info')
                ->visible(fn ($record) => ! empty($record->competence_check_template))
                ->modalHeading(__('railsky.admin.authority_report_settings.modals.configure_field_mapping_for', ['type' => __('railsky.admin.authority_report_settings.report_types.competence_check')]))
                ->modalWidth('7xl')
                ->modalContent(fn ($record) => view('livewire.admin.authority-report-field-mapping', [
                    'settingId' => $record->id,
                    'reportType' => 'competence_check',
                ])),

            Actions\Action::make('configure_certificate_mapping')
                ->label(__('railsky.admin.authority_report_settings.actions.field_mapping_for', ['type' => __('railsky.admin.authority_report_settings.report_types.certificate_proof')]))
                ->icon('heroicon-o-arrows-right-left')
                ->color('info')
                ->visible(fn ($record) => ! empty($record->certificate_proof_template))
                ->modalHeading(__('railsky.admin.authority_report_settings.modals.configure_field_mapping_for', ['type' => __('railsky.admin.authority_report_settings.report_types.certificate_proof')]))
                ->modalWidth('7xl')
                ->modalContent(fn ($record) => view('livewire.admin.authority-report-field-mapping', [
                    'settingId' => $record->id,
                    'reportType' => 'certificate_proof',
                ])),
        ];
    }
}
