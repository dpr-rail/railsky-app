<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TrainingFeedbackFormResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\TrainingFeedbackForm;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class TrainingFeedbackFormResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'training_management';

    protected static ?string $model = TrainingFeedbackForm::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.training');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.training.resources.training_feedback_form.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.training.resources.training_feedback_form.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.training.resources.training_feedback_form.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('Form Name'),

                        Forms\Components\Select::make('form_type')
                            ->options([
                                'trainee' => 'Trainee Feedback',
                                'trainer' => 'Trainer Feedback',
                                'both' => 'Both (Trainee & Trainer)',
                            ])
                            ->required()
                            ->label('Form Type'),

                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->label('Active'),
                    ])->columns(2),

                Section::make('Description')
                    ->schema([
                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull()
                            ->label('Description'),
                    ]),

                Section::make('Form Schema')
                    ->description('Define the structure of the feedback form. Each field can have different types and validation rules.')
                    ->schema([
                        Forms\Components\Repeater::make('schema')
                            ->label('Form Fields')
                            ->schema([
                                Forms\Components\TextInput::make('key')
                                    ->required()
                                    ->label('Field Key')
                                    ->helperText('Unique identifier for this field (e.g., "overall_rating")'),

                                Forms\Components\TextInput::make('label')
                                    ->required()
                                    ->label('Field Label')
                                    ->helperText('Display label for this field'),

                                Forms\Components\Select::make('type')
                                    ->required()
                                    ->options([
                                        'text' => 'Text Input',
                                        'textarea' => 'Text Area',
                                        'number' => 'Number',
                                        'date' => 'Date',
                                        'time' => 'Time',
                                        'datetime' => 'Date & Time',
                                        'likert' => 'Likert Scale',
                                        'checkbox' => 'Checkbox',
                                        'dropdown' => 'Dropdown',
                                        'select' => 'Select',
                                        'file' => 'File Upload',
                                    ])
                                    ->reactive()
                                    ->label('Field Type'),

                                Forms\Components\Toggle::make('required')
                                    ->default(false)
                                    ->label('Required'),

                                Forms\Components\TextInput::make('helper_text')
                                    ->label('Helper Text')
                                    ->helperText('Optional help text shown below the field'),

                                // Likert scale specific
                                Forms\Components\TextInput::make('min')
                                    ->numeric()
                                    ->default(1)
                                    ->visible(fn (Get $get) => $get('type') === 'likert')
                                    ->label('Minimum Value'),

                                Forms\Components\TextInput::make('max')
                                    ->numeric()
                                    ->default(5)
                                    ->visible(fn (Get $get) => $get('type') === 'likert')
                                    ->label('Maximum Value'),

                                // Dropdown/Select options
                                Forms\Components\TagsInput::make('options')
                                    ->visible(fn (Get $get) => in_array($get('type'), ['dropdown', 'select']))
                                    ->label('Options')
                                    ->helperText('Add options for dropdown/select'),

                                // File upload specific
                                Forms\Components\TagsInput::make('allowed_extensions')
                                    ->visible(fn (Get $get) => $get('type') === 'file')
                                    ->placeholder('pdf, jpg, png')
                                    ->label('Allowed File Extensions'),

                                Forms\Components\TextInput::make('max_size_mb')
                                    ->numeric()
                                    ->default(5)
                                    ->visible(fn (Get $get) => $get('type') === 'file')
                                    ->label('Max File Size (MB)'),

                                // Bad results detection
                                Forms\Components\TextInput::make('bad_result_threshold')
                                    ->numeric()
                                    ->visible(fn (Get $get) => in_array($get('type'), ['number', 'likert']))
                                    ->label('Bad Result Threshold')
                                    ->helperText('Values <= this threshold are considered bad (e.g., 2 for a 1-5 scale)'),

                                Forms\Components\TagsInput::make('bad_results')
                                    ->visible(fn (Get $get) => in_array($get('type'), ['dropdown', 'select', 'text']))
                                    ->label('Bad Result Values')
                                    ->helperText('Specific values that are considered bad results'),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->label('Form Name'),

                Tables\Columns\TextColumn::make('form_type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'trainee' => 'info',
                        'trainer' => 'warning',
                        'both' => 'success',
                        default => 'gray',
                    })
                    ->label('Type'),

                Tables\Columns\TextColumn::make('schema')
                    ->formatStateUsing(fn ($state) => is_array($state) ? count($state).' fields' : '0 fields')
                    ->label('Fields'),

                Tables\Columns\IconColumn::make('has_bad_result_fields')
                    ->label('Bad Result Detection')
                    ->boolean()
                    ->getStateUsing(fn ($record) => $record->hasBadResultFields())
                    ->trueIcon('heroicon-o-shield-check')
                    ->falseIcon('heroicon-o-minus-circle')
                    ->trueColor('warning')
                    ->falseColor('gray'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Created At'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active')
                    ->placeholder('All')
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only'),

                Tables\Filters\SelectFilter::make('form_type')
                    ->options([
                        'trainee' => 'Trainee Feedback',
                        'trainer' => 'Trainer Feedback',
                        'both' => 'Both',
                    ])
                    ->label('Form Type'),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrainingFeedbackForms::route('/'),
            'create' => Pages\CreateTrainingFeedbackForm::route('/create'),
            'edit' => Pages\EditTrainingFeedbackForm::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }
}
