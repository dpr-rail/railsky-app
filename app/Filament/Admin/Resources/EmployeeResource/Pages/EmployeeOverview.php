<?php

namespace App\Filament\Admin\Resources\EmployeeResource\Pages;

use App\Filament\Admin\Resources\EmployeeResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class EmployeeOverview extends ViewRecord
{
    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('back')
                ->label(__('railsky.actions.back'))
                ->icon('heroicon-o-arrow-left')
                ->url(fn () => static::getResource()::getUrl('index'))
                ->color('gray'),
        ];
    }

    public function getTitle(): string
    {
        return __('railsky.pages.employee_overview').': '.$this->record->full_name;
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make('employee_tabs')
                    ->tabs([
                        Tab::make('Info')
                            ->label(__('railsky.tabs.employee.info_short'))
                            ->icon('heroicon-o-user')
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.employee.details-table'),
                            ]),

                        Tab::make('Roles')
                            ->label(__('railsky.tabs.employee.roles_short'))
                            ->icon('heroicon-o-briefcase')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.functions-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_functions')
                                            ->label(__('railsky.actions.view_filtered_list'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn () => \App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource::getUrl('index').'?employee_id='.$this->record->id)
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Skills')
                            ->label(__('railsky.tabs.employee.skills_short'))
                            ->icon('heroicon-o-academic-cap')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.qualifications-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_qualifications')
                                            ->label(__('railsky.actions.view_filtered_list'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn () => \App\Filament\Admin\Resources\QualificationResource::getUrl('index').'?employee_id='.$this->record->id)
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Medical')
                            ->label(__('railsky.tabs.employee.medical_short'))
                            ->icon('heroicon-o-heart')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.medical-examinations-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_medical_examinations')
                                            ->label(__('railsky.actions.view_filtered_list'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn () => \App\Filament\Admin\Resources\MedicalExaminationResource::getUrl('index').'?employee_id='.$this->record->id)
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Lang.')
                            ->label(__('railsky.tabs.employee.lang_short'))
                            ->icon('heroicon-o-language')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.language-skills-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_language_skills')
                                            ->label(__('railsky.actions.view_filtered_list'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn () => \App\Filament\Admin\Resources\LanguageSkillResource::getUrl('index').'?employee_id='.$this->record->id)
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Monitor')
                            ->label(__('railsky.tabs.employee.monitor_short'))
                            ->icon('heroicon-o-eye')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.monitorings-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_monitorings')
                                            ->label(__('railsky.actions.view_filtered_list'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn () => \App\Filament\Admin\Resources\EmployeeMonitoringResource::getUrl('index').'?employee_id='.$this->record->id)
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Events')
                            ->label(__('railsky.tabs.employee.events_short'))
                            ->icon('heroicon-o-exclamation-triangle')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.security-events-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_security_events')
                                            ->label(__('railsky.actions.view_filtered_list'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn () => \App\Filament\Admin\Resources\SecurityEventResource::getUrl('index').'?employee_id='.$this->record->id)
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Blocks')
                            ->label(__('railsky.tabs.employee.blocks_short'))
                            ->icon('heroicon-o-no-symbol')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.suspensions-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_suspensions')
                                            ->label(__('railsky.actions.view_filtered_list'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn () => \App\Filament\Admin\Resources\EmployeeSuspensionResource::getUrl('index').'?employee_id='.$this->record->id)
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('ActionPlans')
                            ->label(__('railsky.tabs.employee.action_plans_short'))
                            ->icon('heroicon-o-clipboard-document-list')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.action-plans-table'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_action_plans')
                                            ->label(__('railsky.actions.view_filtered_list'))
                                            ->icon('heroicon-o-list-bullet')
                                            ->url(fn () => \App\Filament\Admin\Resources\EmployeeActionPlanResource::getUrl('index').'?employee_id='.$this->record->id)
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                    ]),
                            ]),

                        Tab::make('Certs')
                            ->label(__('railsky.tabs.employee.certs_short'))
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make()
                                    ->schema([
                                        \Filament\Schemas\Components\View::make('filament.employee.certificates-combined'),
                                    ])
                                    ->headerActions([
                                        Actions\Action::make('view_all_driving_licenses')
                                            ->label(__('railsky.actions.view_driving_licenses'))
                                            ->icon('heroicon-o-identification')
                                            ->url(fn () => \App\Filament\Admin\Resources\DrivingLicenseResource::getUrl('index').'?employee_id='.$this->record->id)
                                            ->color('primary')
                                            ->openUrlInNewTab(),
                                        Actions\Action::make('view_all_additional_certificates')
                                            ->label(__('railsky.actions.view_additional_certificates'))
                                            ->icon('heroicon-o-document-check')
                                            ->url(fn () => \App\Filament\Admin\Resources\AdditionalCertificateResource::getUrl('index').'?employee_id='.$this->record->id)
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
