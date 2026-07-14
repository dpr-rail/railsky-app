<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TrainingContentTypeResource\Pages;
use App\Filament\Admin\Resources\TrainingContentTypeResource\RelationManagers;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\TrainingContentType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class TrainingContentTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'training_management';

    protected static ?string $model = TrainingContentType::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-book-open';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.training');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.training.resources.training_content_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.training.resources.training_content_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.training.resources.training_content_type.plural_label');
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
                            ->label('Name'),

                        Forms\Components\TextInput::make('name_de')
                            ->maxLength(255)
                            ->label('Name (German)'),

                        Forms\Components\TextInput::make('code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->label('Code')
                            ->helperText('Unique identifier for this content type'),

                        Forms\Components\Select::make('measurement_unit')
                            ->required()
                            ->options([
                                'hours' => 'Hours',
                                'shifts' => 'Shifts',
                                'days' => 'Days',
                                'count' => 'Count',
                                'sessions' => 'Sessions',
                                'kilometers' => 'Kilometers',
                            ])
                            ->default('hours')
                            ->live()
                            ->label('Measurement Unit')
                            ->helperText('How is the duration of this training content measured?'),

                        Forms\Components\TextInput::make('minimum_duration')
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01)
                            ->suffix(fn (Get $get) => $get('measurement_unit') ?? 'units')
                            ->label('Minimum Duration')
                            ->helperText('Minimum duration required for a learning record to be recognized (optional)'),

                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->label('Active'),
                    ])->columns(2),

                Section::make('Alternative Credit Ratio')
                    ->description('Define an alternative credit ratio that trainees can optionally select when recording learning')
                    ->schema([
                        Forms\Components\Toggle::make('has_alternative_ratio')
                            ->label('Enable Alternative Ratio')
                            ->live()
                            ->columnSpanFull()
                            ->helperText('Allow trainees to select an alternative credit ratio'),

                        Forms\Components\TextInput::make('alternative_ratio_label')
                            ->label('Label')
                            ->placeholder('e.g., Video Training, Simulation, Self-Study')
                            ->disabled(fn (Get $get) => ! $get('has_alternative_ratio'))
                            ->required(fn (Get $get) => $get('has_alternative_ratio'))
                            ->helperText('How this option will be displayed to trainees'),

                        Forms\Components\TextInput::make('alternative_ratio_value')
                            ->label('Credit Ratio')
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(10)
                            ->step(0.01)
                            ->placeholder('e.g., 0.5 for half credit')
                            ->disabled(fn (Get $get) => ! $get('has_alternative_ratio'))
                            ->required(fn (Get $get) => $get('has_alternative_ratio'))
                            ->helperText('1 = full credit, 0.5 = half credit, 2 = double credit'),
                    ])->columns(2),

                Section::make('Description')
                    ->schema([
                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull()
                            ->label('Description'),

                        Forms\Components\Textarea::make('description_de')
                            ->rows(3)
                            ->columnSpanFull()
                            ->label('Description (German)'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('display_name')
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction))
                    ->label('Name'),

                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->label('Code'),

                Tables\Columns\TextColumn::make('measurement_unit')
                    ->badge()
                    ->label('Measurement Unit'),

                Tables\Columns\TextColumn::make('minimum_duration')
                    ->label('Min. Duration')
                    ->suffix(fn ($record) => ' '.$record->measurement_unit)
                    ->placeholder('-')
                    ->sortable(),

                Tables\Columns\TextColumn::make('alternative_ratio_label')
                    ->label('Alt. Ratio')
                    ->description(fn ($record) => $record->has_alternative_ratio
                        ? "×{$record->alternative_ratio_value}"
                        : null)
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('requirements_count')
                    ->counts('requirements')
                    ->label('Requirements')
                    ->sortable(),

                Tables\Columns\TextColumn::make('feedback_forms_count')
                    ->counts('feedbackForms')
                    ->label('Feedback Forms')
                    ->sortable(),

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

                Tables\Filters\SelectFilter::make('measurement_unit')
                    ->options([
                        'hours' => 'Hours',
                        'shifts' => 'Shifts',
                        'days' => 'Days',
                        'count' => 'Count',
                        'sessions' => 'Sessions',
                        'kilometers' => 'Kilometers',
                    ])
                    ->label('Measurement Unit'),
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
            RelationManagers\RequirementsRelationManager::class,
            RelationManagers\FeedbackFormsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrainingContentTypes::route('/'),
            'create' => Pages\CreateTrainingContentType::route('/create'),
            'edit' => Pages\EditTrainingContentType::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }
}
