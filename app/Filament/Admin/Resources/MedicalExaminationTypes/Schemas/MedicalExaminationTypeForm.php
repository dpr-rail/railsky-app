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
                Section::make(__('railsky.sections.medical_examination_type_details'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('railsky.labels.name_english'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('name_de')
                            ->label(__('railsky.labels.name_german'))
                            ->maxLength(255),

                        TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),

                        Textarea::make('description')
                            ->label(__('railsky.fields.description'))
                            ->rows(3),

                        Textarea::make('description_de')
                            ->label(__('railsky.labels.description_german'))
                            ->rows(3),

                        Select::make('type')
                            ->label(__('railsky.labels.examination_base_type'))
                            ->options([
                                'medical' => __('railsky.options.examination_type.medical'),
                                'psychological' => __('railsky.options.examination_type.psychological'),
                                'combined' => __('railsky.options.examination_type.combined'),
                            ])
                            ->required()
                            ->helperText(__('railsky.help.examination_base_type')),

                        TextInput::make('validity_months')
                            ->label(__('railsky.labels.validity_duration_months'))
                            ->numeric()
                            ->required()
                            ->default(36)
                            ->helperText(__('railsky.help.default_validity_duration')),

                        TextInput::make('renewal_reminder_days')
                            ->label(__('railsky.labels.renewal_reminder_days'))
                            ->numeric()
                            ->default(60),

                        Toggle::make('is_mandatory')
                            ->label(__('railsky.labels.mandatory_examination'))
                            ->default(false),

                        Toggle::make('is_active')
                            ->label(__('railsky.fields.active'))
                            ->default(true),

                        TextInput::make('sort_order')
                            ->label(__('railsky.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                    ])->columns(2),

                Section::make(__('railsky.sections.function_assignment'))
                    ->description(__('railsky.help.functions_requiring_examination'))
                    ->schema([
                        Select::make('required_for_functions')
                            ->label(__('railsky.labels.required_for_functions'))
                            ->multiple()
                            ->options(EmployeeFunction::pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->helperText(__('railsky.help.select_required_functions')),
                    ]),

                Section::make(__('railsky.sections.age_dependent_requirements'))
                    ->description(__('railsky.help.age_dependent_requirements'))
                    ->schema([
                        Repeater::make('age_requirements')
                            ->label(__('railsky.labels.age_dependent_intervals'))
                            ->schema([
                                TextInput::make('min_age')
                                    ->label(__('railsky.labels.min_age'))
                                    ->numeric()
                                    ->required()
                                    ->minValue(16)
                                    ->maxValue(99),

                                TextInput::make('max_age')
                                    ->label(__('railsky.labels.max_age'))
                                    ->numeric()
                                    ->required()
                                    ->minValue(16)
                                    ->maxValue(99),

                                TextInput::make('interval_months')
                                    ->label(__('railsky.labels.interval_months'))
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

                Section::make(__('railsky.sections.external_providers'))
                    ->schema([
                        Toggle::make('requires_external_provider')
                            ->label(__('railsky.labels.requires_external_provider'))
                            ->reactive(),

                        Textarea::make('external_provider_requirements')
                            ->label(__('railsky.labels.external_provider_requirements'))
                            ->rows(3)
                            ->visible(fn ($get) => $get('requires_external_provider')),

                        TextInput::make('standard_cost')
                            ->label(__('railsky.labels.standard_cost'))
                            ->numeric()
                            ->step(0.01)
                            ->prefix('€'),
                    ])->columns(2),
            ]);
    }
}
