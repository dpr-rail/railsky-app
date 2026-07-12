<?php

namespace App\Filament\Admin\Resources\MedicalExaminationTypes\Schemas;

use App\Models\EmployeeFunction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MedicalExaminationTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Untersuchungsart Details')
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('name_de')
                            ->label('Name (Deutsch)')
                            ->maxLength(255),

                        TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),

                        Textarea::make('description')
                            ->label('Beschreibung')
                            ->rows(3),

                        Textarea::make('description_de')
                            ->label('Beschreibung (Deutsch)')
                            ->rows(3),

                        Select::make('type')
                            ->label('Untersuchungstyp')
                            ->options([
                                'medical' => 'Medizinische Untersuchung',
                                'psychological' => 'Psychologische Untersuchung',
                                'combined' => 'Kombinierte Untersuchung',
                            ])
                            ->required()
                            ->helperText(__('railsky.help.examination_base_type')),

                        TextInput::make('validity_months')
                            ->label('Gültigkeitsdauer (Monate)')
                            ->numeric()
                            ->required()
                            ->default(36)
                            ->helperText(__('railsky.help.default_validity_duration')),

                        TextInput::make('renewal_reminder_days')
                            ->label('Erinnerung vor Ablauf (Tage)')
                            ->numeric()
                            ->default(60),

                        Toggle::make('is_mandatory')
                            ->label('Pflichtuntersuchung')
                            ->default(false),

                        Toggle::make('is_active')
                            ->label('Aktiv')
                            ->default(true),

                        TextInput::make('sort_order')
                            ->label('Sortierreihenfolge')
                            ->numeric()
                            ->default(0),
                    ])->columns(2),

                Section::make('Funktionszuordnung')
                    ->description('Für welche Funktionen ist diese Untersuchung erforderlich?')
                    ->schema([
                        Select::make('required_for_functions')
                            ->label('Erforderlich für Funktionen')
                            ->multiple()
                            ->options(EmployeeFunction::pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->helperText(__('railsky.help.select_required_functions')),
                    ]),

                Section::make('Altersabhängige Anforderungen')
                    ->description('Definieren Sie unterschiedliche Untersuchungsintervalle basierend auf dem Alter')
                    ->schema([
                        Repeater::make('age_requirements')
                            ->label('Altersabhängige Intervalle')
                            ->schema([
                                TextInput::make('min_age')
                                    ->label('Mindestalter')
                                    ->numeric()
                                    ->required()
                                    ->minValue(16)
                                    ->maxValue(99),

                                TextInput::make('max_age')
                                    ->label('Höchstalter')
                                    ->numeric()
                                    ->required()
                                    ->minValue(16)
                                    ->maxValue(99),

                                TextInput::make('interval_months')
                                    ->label('Intervall (Monate)')
                                    ->numeric()
                                    ->required()
                                    ->minValue(1)
                                    ->helperText(__('railsky.help.interval_examples')),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->helperText(__('railsky.help.age_interval_standard'))
                            ->collapsible(),
                    ]),

                Section::make('Externe Anbieter')
                    ->schema([
                        Toggle::make('requires_external_provider')
                            ->label('Externer Anbieter erforderlich')
                            ->reactive(),

                        Textarea::make('external_provider_requirements')
                            ->label('Anforderungen an externe Anbieter')
                            ->rows(3)
                            ->visible(fn ($get) => $get('requires_external_provider')),

                        TextInput::make('standard_cost')
                            ->label('Standardkosten (EUR)')
                            ->numeric()
                            ->step(0.01)
                            ->prefix('€'),
                    ])->columns(2),
            ]);
    }
}
