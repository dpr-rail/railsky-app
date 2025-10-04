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
                Tabs::make('EmployeeTabs')
                    ->tabs([
                        Tab::make('details')
                            ->label('')
                            ->icon('heroicon-o-user')
                            ->iconColor('primary')
                            ->extraAttributes([
                                'title' => Translation::getTranslation('railsky.tabs.employee.details', 'Details')
                            ])
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.employee.details-table'),
                            ]),

                        Tab::make('functions')
                            ->label('')
                            ->icon('heroicon-o-briefcase')
                            ->iconColor('primary')
                            ->extraAttributes([
                                'title' => Translation::getTranslation('railsky.tabs.employee.functions', 'Funktionen')
                            ])
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.employee.functions-table'),
                            ]),

                        Tab::make('qualifications')
                            ->label('')
                            ->icon('heroicon-o-academic-cap')
                            ->iconColor('primary')
                            ->extraAttributes([
                                'title' => Translation::getTranslation('railsky.tabs.employee.qualifications', 'Qualifikationen')
                            ])
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.employee.qualifications-table'),
                            ]),

                        Tab::make('medical_examinations')
                            ->label('')
                            ->icon('heroicon-o-heart')
                            ->iconColor('primary')
                            ->extraAttributes([
                                'title' => Translation::getTranslation('railsky.tabs.employee.medical_examinations', 'Ärztliche Untersuchungen')
                            ])
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.employee.medical-examinations-table'),
                            ]),

                        Tab::make('language_skills')
                            ->label('')
                            ->icon('heroicon-o-language')
                            ->iconColor('primary')
                            ->extraAttributes([
                                'title' => Translation::getTranslation('railsky.tabs.employee.language_skills', 'Sprachkenntnisse')
                            ])
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.employee.language-skills-table'),
                            ]),

                        Tab::make('monitorings')
                            ->label('')
                            ->icon('heroicon-o-eye')
                            ->iconColor('primary')
                            ->extraAttributes([
                                'title' => Translation::getTranslation('railsky.tabs.employee.monitorings', 'Überwachungen')
                            ])
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.employee.monitorings-table'),
                            ]),

                        Tab::make('security_events')
                            ->label('')
                            ->icon('heroicon-o-exclamation-triangle')
                            ->iconColor('primary')
                            ->extraAttributes([
                                'title' => Translation::getTranslation('railsky.tabs.employee.security_events', 'Ereignisse')
                            ])
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.employee.security-events-table'),
                            ]),

                        Tab::make('suspensions')
                            ->label('')
                            ->icon('heroicon-o-no-symbol')
                            ->iconColor('primary')
                            ->extraAttributes([
                                'title' => Translation::getTranslation('railsky.tabs.employee.suspensions', 'Sperrungen')
                            ])
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.employee.suspensions-table'),
                            ]),

                        Tab::make('certificates')
                            ->label('')
                            ->icon('heroicon-o-document-text')
                            ->iconColor('primary')
                            ->extraAttributes([
                                'title' => Translation::getTranslation('railsky.tabs.employee.certificates', 'Bescheinigungen')
                            ])
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.employee.certificates-combined'),
                            ]),
                    ])
                    ->persistTabInQueryString()
                    ->columnSpanFull(),
            ]);
    }

}