<?php

namespace App\Filament\Admin\Resources\ExamTypeResource\RelationManagers;

use App\Models\QualificationType;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class AssessmentFormsRelationManager extends RelationManager
{
    protected static string $relationship = 'assessmentForms';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.sections.basic_information'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label(__('railsky.training.labels.form_name')),

                        Forms\Components\Textarea::make('description')
                            ->rows(2)
                            ->label(__('railsky.labels.description')),
                    ]),

                Section::make(__('railsky.training.sections.form_fields_niederschrift'))
                    ->description(__('railsky.training.help.form_fields_niederschrift_description'))
                    ->schema([
                        Forms\Components\Repeater::make('schema')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('field_name')
                                            ->required()
                                            ->label(__('railsky.training.labels.field_key'))
                                            ->helperText(__('railsky.training.help.field_key_internal_identifier')),

                                        Forms\Components\Select::make('field_type')
                                            ->required()
                                            ->options([
                                                'text' => __('railsky.training.options.assessment_field_type.text'),
                                                'textarea' => __('railsky.training.options.assessment_field_type.textarea'),
                                                'number' => __('railsky.training.options.assessment_field_type.number'),
                                                'date' => __('railsky.training.options.assessment_field_type.date'),
                                                'datetime' => __('railsky.training.options.assessment_field_type.datetime'),
                                                'select' => __('railsky.training.options.assessment_field_type.select'),
                                                'checkbox' => __('railsky.training.options.assessment_field_type.checkbox'),
                                                'likert_scale' => __('railsky.training.options.assessment_field_type.likert_scale'),
                                                'pass_fail' => __('railsky.training.options.assessment_field_type.pass_fail'),
                                            ])
                                            ->label(__('railsky.training.labels.field_type'))
                                            ->live(),

                                        Forms\Components\TextInput::make('label')
                                            ->required()
                                            ->label(__('railsky.training.labels.display_label')),

                                        Forms\Components\Toggle::make('required')
                                            ->default(false)
                                            ->label(__('railsky.training.labels.required')),
                                    ]),

                                Forms\Components\Textarea::make('options')
                                    ->rows(2)
                                    ->label(__('railsky.training.labels.options_one_per_line'))
                                    ->visible(fn (Get $get) => $get('field_type') === 'select')
                                    ->helperText(__('railsky.training.help.options_one_per_line_pass_help')),

                                Fieldset::make(__('railsky.training.sections.passing_criteria'))
                                    ->schema([
                                        Forms\Components\Toggle::make('has_passing_criterion')
                                            ->label(__('railsky.training.labels.has_passing_criterion'))
                                            ->live()
                                            ->helperText(__('railsky.training.help.has_passing_criterion_help')),

                                        Forms\Components\Select::make('passing_criterion_type')
                                            ->label(__('railsky.training.labels.criterion_type'))
                                            ->options([
                                                'minimum_value' => __('railsky.training.options.passing_criterion_type.minimum_value'),
                                                'maximum_value' => __('railsky.training.options.passing_criterion_type.maximum_value'),
                                                'specific_options' => __('railsky.training.options.passing_criterion_type.specific_options'),
                                                'must_be_true' => __('railsky.training.options.passing_criterion_type.must_be_true'),
                                                'must_be_false' => __('railsky.training.options.passing_criterion_type.must_be_false'),
                                            ])
                                            ->visible(fn (Get $get) => $get('has_passing_criterion'))
                                            ->live(),

                                        Forms\Components\TextInput::make('passing_threshold')
                                            ->label(__('railsky.training.labels.threshold_value'))
                                            ->numeric()
                                            ->helperText(__('railsky.training.help.threshold_value_help'))
                                            ->visible(fn (Get $get) => $get('has_passing_criterion') &&
                                                in_array($get('passing_criterion_type'), ['minimum_value', 'maximum_value'])
                                            ),

                                        Forms\Components\Textarea::make('passing_options')
                                            ->label(__('railsky.training.labels.passing_options'))
                                            ->rows(2)
                                            ->helperText(__('railsky.training.help.passing_options_help'))
                                            ->visible(fn (Get $get) => $get('has_passing_criterion') &&
                                                $get('passing_criterion_type') === 'specific_options'
                                            ),
                                    ])
                                    ->columns(2)
                                    ->visible(fn (Get $get) => in_array($get('field_type'), ['number', 'select', 'checkbox', 'likert_scale', 'pass_fail'])),

                                Fieldset::make(__('railsky.training.sections.operational_danger'))
                                    ->schema([
                                        Forms\Components\Toggle::make('allow_operational_danger')
                                            ->label(__('railsky.training.labels.enable_operational_danger_detection'))
                                            ->default(true)
                                            ->helperText(__('railsky.training.help.enable_operational_danger_detection_help')),

                                        Forms\Components\Textarea::make('operational_danger_help')
                                            ->label(__('railsky.training.labels.operational_danger_guidance'))
                                            ->rows(2)
                                            ->placeholder(__('railsky.training.help.operational_danger_placeholder'))
                                            ->helperText(__('railsky.training.help.operational_danger_guidance_help')),
                                    ])
                                    ->columns(1),

                                Forms\Components\Textarea::make('helperText')
                                    ->rows(1)
                                    ->label(__('railsky.training.labels.helper_text_for_examiner')),
                            ])
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->addActionLabel(__('railsky.training.actions.add_assessment_item'))
                            ->live(), // Make schema live so competency dropdown updates
                    ]),

                Section::make(__('railsky.training.sections.competency_mapping'))
                    ->description(__('railsky.training.help.competency_mapping_description'))
                    ->schema([
                        Forms\Components\Repeater::make('competencyMappings')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('qualification_type_id')
                                    ->label(__('railsky.training.labels.competency'))
                                    ->options(fn () => QualificationType::orderBy('name')->pluck('name', 'id'))
                                    ->required()
                                    ->searchable(),

                                Forms\Components\Select::make('schema_field_key')
                                    ->label(__('railsky.training.labels.linked_form_field'))
                                    ->options(function (Get $get) {
                                        $schema = $get('../../schema') ?? [];
                                        $options = [];
                                        foreach ($schema as $field) {
                                            if (! empty($field['field_name']) && ! empty($field['label'])) {
                                                $options[$field['field_name']] = $field['label'].' ('.($field['field_type'] ?? 'unknown').')';
                                            }
                                        }

                                        return $options;
                                    })
                                    ->helperText(__('railsky.training.help.select_form_field_for_competency'))
                                    ->placeholder(__('railsky.training.help.select_form_field_placeholder'))
                                    ->required(),

                                Forms\Components\Textarea::make('assessment_criteria')
                                    ->label(__('railsky.training.labels.assessment_notes'))
                                    ->rows(2)
                                    ->helperText(__('railsky.training.help.assessment_notes_help'))
                                    ->columnSpan(2),

                                Forms\Components\TextInput::make('display_order')
                                    ->label(__('railsky.training.labels.display_order'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->helperText(__('railsky.training.help.display_order_help')),
                            ])
                            ->columns(2)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['qualification_type_id']
                                    ? QualificationType::find($state['qualification_type_id'])?->name
                                    : __('railsky.training.labels.new_competency')
                            )
                            ->addActionLabel(__('railsky.training.actions.add_competency'))
                            ->reorderable()
                            ->reorderableWithButtons(),
                    ]),

                Section::make(__('railsky.training.sections.approval_workflow'))
                    ->schema([
                        Forms\Components\Toggle::make('requires_all_examiners_approval')
                            ->default(false)
                            ->label(__('railsky.training.labels.require_all_examiners_approval'))
                            ->helperText(__('railsky.training.help.require_all_examiners_help')),

                        Forms\Components\Toggle::make('requires_manager_approval')
                            ->default(true)
                            ->label(__('railsky.training.labels.require_manager_approval'))
                            ->helperText(__('railsky.training.help.require_manager_approval_help')),
                    ])
                    ->columns(2),

                Forms\Components\Toggle::make('is_active')
                    ->default(true)
                    ->label(__('railsky.labels.active')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('description')
                    ->limit(50)
                    ->wrap(),

                Tables\Columns\TextColumn::make('schema')
                    ->label(__('railsky.labels.fields'))
                    ->formatStateUsing(fn ($state) => count($state ?? []).' field(s)'),

                Tables\Columns\TextColumn::make('competencyMappings')
                    ->label(__('railsky.labels.competencies'))
                    ->formatStateUsing(fn ($record) => $record->competencyMappings->count().' competency(ies)')
                    ->color(fn ($record) => $record->competencyMappings->count() > 0 ? 'success' : 'warning'),

                Tables\Columns\IconColumn::make('requires_all_examiners_approval')
                    ->boolean()
                    ->label(__('railsky.labels.all_examiners')),

                Tables\Columns\IconColumn::make('requires_manager_approval')
                    ->boolean()
                    ->label(__('railsky.labels.manager')),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label(__('railsky.labels.active')),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Actions\CreateAction::make(),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
