<?php

namespace App\Filament\Admin\Resources\AuthorityReportSettingResource\Pages;

use App\Filament\Admin\Resources\AuthorityReportSettingResource;
use App\Models\AuthorityReportSetting;
use App\Services\PdfFormFieldExtractorService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Auth;

class ManageAuthorityReportSettings extends ManageRecords
{
    protected static string $resource = AuthorityReportSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Einstellungen erstellen')
                ->mutateFormDataUsing(function (array $data): array {

                    return $data;
                })
                ->visible(fn () => !$this->getTableQuery()->exists()),
        ];
    }

    public function getTitle(): string
    {
        return 'Behördenmeldungen - Einstellungen';
    }

    public function getHeading(): string
    {
        return 'Behördenmeldungen - Einstellungen';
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
                ->label('Feld-Mapping: Beschäftigungserklärung')
                ->icon('heroicon-o-arrows-right-left')
                ->color('info')
                ->visible(fn ($record) => !empty($record->employment_declaration_template))
                ->modalHeading('Feld-Mapping konfigurieren: Beschäftigungserklärung')
                ->modalWidth('7xl')
                ->modalContent(fn ($record) => view('livewire.admin.authority-report-field-mapping', [
                    'settingId' => $record->id,
                    'reportType' => 'employment_declaration',
                ])),

            Actions\Action::make('configure_competence_mapping')
                ->label('Feld-Mapping: Fachkenntnisüberprüfung')
                ->icon('heroicon-o-arrows-right-left')
                ->color('info')
                ->visible(fn ($record) => !empty($record->competence_check_template))
                ->modalHeading('Feld-Mapping konfigurieren: Fachkenntnisüberprüfung')
                ->modalWidth('7xl')
                ->modalContent(fn ($record) => view('livewire.admin.authority-report-field-mapping', [
                    'settingId' => $record->id,
                    'reportType' => 'competence_check',
                ])),

            Actions\Action::make('configure_certificate_mapping')
                ->label('Feld-Mapping: Zusatzbescheinigung')
                ->icon('heroicon-o-arrows-right-left')
                ->color('info')
                ->visible(fn ($record) => !empty($record->certificate_proof_template))
                ->modalHeading('Feld-Mapping konfigurieren: Zusatzbescheinigung')
                ->modalWidth('7xl')
                ->modalContent(fn ($record) => view('livewire.admin.authority-report-field-mapping', [
                    'settingId' => $record->id,
                    'reportType' => 'certificate_proof',
                ])),
        ];
    }
}
