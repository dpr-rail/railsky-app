<?php

namespace App\Filament\Admin\Resources\EmployeeResource\Pages;

use App\Filament\Admin\Resources\EmployeeResource;
use App\Models\Translation;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\Badge;
use Filament\Actions;
use Livewire\Component;

class EmployeeOverview extends ViewRecord
{
    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('back')
                ->label(Translation::getTranslation('railsky.actions.back', 'Zurück'))
                ->icon('heroicon-o-arrow-left')
                ->url(fn() => static::getResource()::getUrl('index'))
                ->color('gray'),
        ];
    }

    public function getTitle(): string
    {
        return Translation::getTranslation('railsky.pages.employee_overview', 'Mitarbeiter Übersicht') . ': ' . $this->record->full_name;
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make('employee_tabs')
                    ->tabs([
                        Tab::make('Info')
                            ->label(Translation::getTranslation('railsky.tabs.employee.info_short', 'Info'))
                            ->icon('heroicon-o-user')
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.employee.details-table'),
                            ]),

                        Tab::make('Roles')
                            ->label(Translation::getTranslation('railsky.tabs.employee.roles_short', 'Rollen'))
                            ->icon('heroicon-o-briefcase')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.functions-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_functions')
                                            ->label(Translation::getTranslation('railsky.actions.view_filtered_list', 'Gefilterte Liste öffnen'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn() => \App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource::getUrl('index', [
                                                'tableFilters' => [
                                                    'employee_id' => ['value' => $this->record->id]
                                                ]
                                            ]))
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Skills')
                            ->label(Translation::getTranslation('railsky.tabs.employee.skills_short', 'Quali.'))
                            ->icon('heroicon-o-academic-cap')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.qualifications-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_qualifications')
                                            ->label(Translation::getTranslation('railsky.actions.view_filtered_list', 'Gefilterte Liste öffnen'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn() => \App\Filament\Admin\Resources\QualificationResource::getUrl('index', [
                                                'tableFilters' => [
                                                    'employee_id' => ['value' => $this->record->id]
                                                ]
                                            ]))
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Medical')
                            ->label(Translation::getTranslation('railsky.tabs.employee.medical_short', 'Medizin'))
                            ->icon('heroicon-o-heart')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.medical-examinations-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_medical_examinations')
                                            ->label(Translation::getTranslation('railsky.actions.view_filtered_list', 'Gefilterte Liste öffnen'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn() => \App\Filament\Admin\Resources\MedicalExaminationResource::getUrl('index', [
                                                'tableFilters' => [
                                                    'employee_id' => ['value' => $this->record->id]
                                                ]
                                            ]))
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Lang.')
                            ->label(Translation::getTranslation('railsky.tabs.employee.lang_short', 'Sprache'))
                            ->icon('heroicon-o-language')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.language-skills-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_language_skills')
                                            ->label(Translation::getTranslation('railsky.actions.view_filtered_list', 'Gefilterte Liste öffnen'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn() => \App\Filament\Admin\Resources\LanguageSkillResource::getUrl('index', [
                                                'tableFilters' => [
                                                    'employee_id' => ['value' => $this->record->id]
                                                ]
                                            ]))
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Monitor')
                            ->label(Translation::getTranslation('railsky.tabs.employee.monitor_short', 'Überw.'))
                            ->icon('heroicon-o-eye')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.monitorings-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_monitorings')
                                            ->label(Translation::getTranslation('railsky.actions.view_filtered_list', 'Gefilterte Liste öffnen'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn() => \App\Filament\Admin\Resources\EmployeeMonitoringResource::getUrl('index', [
                                                'tableFilters' => [
                                                    'employee_id' => ['value' => $this->record->id]
                                                ]
                                            ]))
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Events')
                            ->label(Translation::getTranslation('railsky.tabs.employee.events_short', 'Ereign.'))
                            ->icon('heroicon-o-exclamation-triangle')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.security-events-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_security_events')
                                            ->label(Translation::getTranslation('railsky.actions.view_filtered_list', 'Gefilterte Liste öffnen'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn() => \App\Filament\Admin\Resources\SecurityEventResource::getUrl('index', [
                                                'tableFilters' => [
                                                    'employee_id' => ['value' => $this->record->id]
                                                ]
                                            ]))
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Blocks')
                            ->label(Translation::getTranslation('railsky.tabs.employee.blocks_short', 'Sperr.'))
                            ->icon('heroicon-o-no-symbol')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.suspensions-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_suspensions')
                                            ->label(Translation::getTranslation('railsky.actions.view_filtered_list', 'Gefilterte Liste öffnen'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn() => \App\Filament\Admin\Resources\EmployeeSuspensionResource::getUrl('index', [
                                                'tableFilters' => [
                                                    'employee_id' => ['value' => $this->record->id]
                                                ]
                                            ]))
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('ActionPlans')
                            ->label(Translation::getTranslation('railsky.tabs.employee.action_plans_short', 'Aktionsp.'))
                            ->icon('heroicon-o-clipboard-document-list')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.action-plans-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_action_plans')
                                            ->label(Translation::getTranslation('railsky.actions.view_filtered_list', 'Gefilterte Liste öffnen'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn() => \App\Filament\Admin\Resources\EmployeeActionPlanResource::getUrl('index', [
                                                'tableFilters' => [
                                                    'employee_id' => ['value' => $this->record->id]
                                                ]
                                            ]))
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Certs')
                            ->label(Translation::getTranslation('railsky.tabs.employee.certs_short', 'Beschein.'))
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.certificates-combined'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_driving_licenses')
                                            ->label(Translation::getTranslation('railsky.actions.view_driving_licenses', 'Triebfahrzeugführerscheine'))
                                            ->icon('heroicon-o-identification')
                                            ->url(fn() => \App\Filament\Admin\Resources\DrivingLicenseResource::getUrl('index', [
                                                'tableFilters' => [
                                                    'employee_id' => ['value' => $this->record->id]
                                                ]
                                            ]))
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                        Actions\Action::make('view_all_additional_certificates')
                                            ->label(Translation::getTranslation('railsky.actions.view_additional_certificates', 'Zusatzbescheinigungen'))
                                            ->icon('heroicon-o-document-check')
                                            ->url(fn() => \App\Filament\Admin\Resources\AdditionalCertificateResource::getUrl('index', [
                                                'tableFilters' => [
                                                    'employee_id' => ['value' => $this->record->id]
                                                ]
                                            ]))
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),
                    ])
                    ->persistTabInQueryString()
                    ->columnSpanFull(),
            ]);
    }

}