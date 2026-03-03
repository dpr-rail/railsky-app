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
                Section::make('Basic Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('Form Name'),

                        Forms\Components\Textarea::make('description')
                            ->rows(2)
                            ->label('Description'),
                    ]),

                Section::make('1. Form Fields (Niederschrift)')
                    ->description('FIRST: Define the assessment criteria fields that examiners fill out. Each field can have passing criteria and operational danger detection.')
                    ->schema([
                        Forms\Components\Repeater::make('schema')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('field_name')
                                            ->required()
                                            ->label('Field Key')
                                            ->helperText('Internal identifier (no spaces)'),

                                        Forms\Components\Select::make('field_type')
                                            ->required()
                                            ->options([
                                                'text' => 'Text',
                                                'textarea' => 'Text Area',
                                                'number' => 'Number / Percentage',
                                                'date' => 'Date',
                                                'datetime' => 'Date & Time',
                                                'select' => 'Dropdown',
                                                'checkbox' => 'Checkbox',
                                                'likert_scale' => 'Likert Scale (1-5)',
                                                'pass_fail' => 'Pass/Fail Toggle',
                                            ])
                                            ->label('Field Type')
                                            ->live(),

                                        Forms\Components\TextInput::make('label')
                                            ->required()
                                            ->label('Display Label'),

                                        Forms\Components\Toggle::make('required')
                                            ->default(false)
                                            ->label('Required'),
                                    ]),

                                Forms\Components\Textarea::make('options')
                                    ->rows(2)
                                    ->label('Options (one per line)')
                                    ->visible(fn (Get $get) => $get('field_type') === 'select')
                                    ->helperText('Enter each option on a new line. Mark passing options with [PASS] prefix, e.g.: [PASS] Option A'),

                                Fieldset::make('Passing Criteria')
                                    ->schema([
                                        Forms\Components\Toggle::make('has_passing_criterion')
                                            ->label('Has Passing Criterion')
                                            ->live()
                                            ->helperText('Enable to define what constitutes a passing result'),

                                        Forms\Components\Select::make('passing_criterion_type')
                                            ->label('Criterion Type')
                                            ->options([
                                                'minimum_value' => 'Minimum Value (e.g., >= 70%)',
                                                'maximum_value' => 'Maximum Value (e.g., <= 3 errors)',
                                                'specific_options' => 'Specific Options (for dropdowns)',
                                                'must_be_true' => 'Must be true/checked',
                                                'must_be_false' => 'Must be false/unchecked',
                                            ])
                                            ->visible(fn (Get $get) => $get('has_passing_criterion'))
                                            ->live(),

                                        Forms\Components\TextInput::make('passing_threshold')
                                            ->label('Threshold Value')
                                            ->numeric()
                                            ->helperText('Minimum or maximum value to pass')
                                            ->visible(fn (Get $get) => $get('has_passing_criterion') &&
                                                in_array($get('passing_criterion_type'), ['minimum_value', 'maximum_value'])
                                            ),

                                        Forms\Components\Textarea::make('passing_options')
                                            ->label('Passing Options')
                                            ->rows(2)
                                            ->helperText('Options that count as passing (one per line)')
                                            ->visible(fn (Get $get) => $get('has_passing_criterion') &&
                                                $get('passing_criterion_type') === 'specific_options'
                                            ),
                                    ])
                                    ->columns(2)
                                    ->visible(fn (Get $get) => in_array($get('field_type'), ['number', 'select', 'checkbox', 'likert_scale', 'pass_fail'])),

                                Fieldset::make('Operational Danger (Betriebsgefahr)')
                                    ->schema([
                                        Forms\Components\Toggle::make('allow_operational_danger')
                                            ->label('Enable Operational Danger Detection')
                                            ->default(true)
                                            ->helperText('Allow examiner to flag this criterion as operational danger'),

                                        Forms\Components\Textarea::make('operational_danger_help')
                                            ->label('Guidance for Operational Danger')
                                            ->rows(2)
                                            ->placeholder('When should the examiner flag this as operational danger?')
                                            ->helperText('Instructions for the examiner on when to flag operational danger'),
                                    ])
                                    ->columns(1),

                                Forms\Components\Textarea::make('helperText')
                                    ->rows(1)
                                    ->label('Helper Text for Examiner'),
                            ])
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->addActionLabel('Add Assessment Item')
                            ->live(), // Make schema live so competency dropdown updates
                    ]),

                Section::make('2. Competency Mapping')
                    ->description('SECOND: Link each competency to the form field that assesses it. All competencies must pass for the exam attempt to be successful.')
                    ->schema([
                        Forms\Components\Repeater::make('competencyMappings')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('qualification_type_id')
                                    ->label('Competency')
                                    ->options(fn () => QualificationType::orderBy('name')->pluck('name', 'id'))
                                    ->required()
                                    ->searchable(),

                                Forms\Components\Select::make('schema_field_key')
                                    ->label('Linked Form Field')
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
                                    ->helperText('Select the form field that assesses this competency')
                                    ->placeholder('Select a form field...')
                                    ->required(),

                                Forms\Components\Textarea::make('assessment_criteria')
                                    ->label('Assessment Notes')
                                    ->rows(2)
                                    ->helperText('Optional: Additional notes')
                                    ->columnSpan(2),

                                Forms\Components\TextInput::make('display_order')
                                    ->label('Display Order')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->helperText('Order on certificate'),
                            ])
                            ->columns(2)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['qualification_type_id']
                                    ? QualificationType::find($state['qualification_type_id'])?->name
                                    : 'New Competency'
                            )
                            ->addActionLabel('Add Competency')
                            ->reorderable()
                            ->reorderableWithButtons(),
                    ]),

                Section::make('3. Approval Workflow')
                    ->schema([
                        Forms\Components\Toggle::make('requires_all_examiners_approval')
                            ->default(false)
                            ->label('Require All Examiners Approval')
                            ->helperText('If enabled, all examiners must approve the assessment'),

                        Forms\Components\Toggle::make('requires_manager_approval')
                            ->default(true)
                            ->label('Require Manager Approval')
                            ->helperText('If enabled, exam organization manager must approve'),
                    ])
                    ->columns(2),

                Forms\Components\Toggle::make('is_active')
                    ->default(true)
                    ->label('Active'),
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
                    ->label('Fields')
                    ->formatStateUsing(fn ($state) => count($state ?? []).' field(s)'),

                Tables\Columns\TextColumn::make('competencyMappings')
                    ->label('Competencies')
                    ->formatStateUsing(fn ($record) => $record->competencyMappings->count().' competency(ies)')
                    ->color(fn ($record) => $record->competencyMappings->count() > 0 ? 'success' : 'warning'),

                Tables\Columns\IconColumn::make('requires_all_examiners_approval')
                    ->boolean()
                    ->label('All Examiners'),

                Tables\Columns\IconColumn::make('requires_manager_approval')
                    ->boolean()
                    ->label('Manager'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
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
