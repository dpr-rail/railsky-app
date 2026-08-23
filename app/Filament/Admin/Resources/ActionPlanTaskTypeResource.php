<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ActionPlanTaskTypeResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\ActionPlanTaskType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ActionPlanTaskTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = ActionPlanTaskType::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 14;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.action_plan_task_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.action_plan_task_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.action_plan_task_type.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make(__('railsky.sections.action_plan_task_type_details'))
                    ->tabs([
                        Tabs\Tab::make(__('railsky.tabs.basic_data'))
                            ->schema([
                                Section::make(__('railsky.sections.designation'))
                                    ->schema([
                                        Forms\Components\TextInput::make('code')
                                            ->label(t('railsky.labels.code'))
                                            ->required()
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(255)
                                            ->helperText(t('railsky.help.unique_identifier_example')),
                                        Forms\Components\TextInput::make('name')
                                            ->label(t('railsky.labels.name_english'))
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('name_de')
                                            ->label(t('railsky.labels.name_german'))
                                            ->maxLength(255),
                                    ])->columns(3),

                                Section::make(__('railsky.sections.description'))
                                    ->schema([
                                        Forms\Components\Textarea::make('description')
                                            ->label(t('railsky.labels.description_english'))
                                            ->rows(3),
                                        Forms\Components\Textarea::make('description_de')
                                            ->label(t('railsky.labels.description_german'))
                                            ->rows(3),
                                    ])->columns(2),

                                Section::make(__('railsky.sections.configuration'))
                                    ->schema([
                                        Forms\Components\Select::make('category')
                                            ->label(t('railsky.labels.category'))
                                            ->options(ActionPlanTaskType::CATEGORIES)
                                            ->default('optional'),
                                        Forms\Components\Select::make('responsible_role')
                                            ->label(t('railsky.labels.default_responsible_role'))
                                            ->options(ActionPlanTaskType::RESPONSIBLE_ROLES)
                                            ->nullable(),
                                        Forms\Components\TextInput::make('default_estimated_hours')
                                            ->label(t('railsky.labels.default_estimated_hours'))
                                            ->numeric()
                                            ->step(0.5)
                                            ->minValue(0),
                                        Forms\Components\Toggle::make('requires_approval_by_default')
                                            ->label(t('railsky.labels.requires_approval_by_default'))
                                            ->default(false),
                                    ])->columns(2),

                                Section::make(__('railsky.sections.status'))
                                    ->schema([
                                        Forms\Components\Toggle::make('is_active')
                                            ->label(t('railsky.fields.active'))
                                            ->default(true),
                                        Forms\Components\TextInput::make('sort_order')
                                            ->label(t('railsky.labels.sort_order'))
                                            ->numeric()
                                            ->default(0),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.default_verification_criteria'))
                            ->schema([
                                Section::make(__('railsky.sections.evaluation_criteria'))
                                    ->schema([
                                        Forms\Components\Repeater::make('default_verification_criteria')
                                            ->label(t('railsky.labels.default_verification_criteria'))
                                            ->schema([
                                                Forms\Components\TextInput::make('criterion')
                                                    ->label(t('railsky.labels.criterion'))
                                                    ->required(),
                                                Forms\Components\Textarea::make('description')
                                                    ->label(t('railsky.fields.description'))
                                                    ->rows(2),
                                                Forms\Components\Select::make('required')
                                                    ->label(t('railsky.labels.mandatory_criterion'))
                                                    ->options([
                                                        true => __('railsky.labels.yes'),
                                                        false => __('railsky.labels.no'),
                                                    ])
                                                    ->default(true),
                                            ])
                                            ->columns(3)
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['criterion'] ?? __('railsky.labels.new_criterion')),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(t('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('display_name')
                    ->label(t('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de']),
                Tables\Columns\BadgeColumn::make('category')
                    ->label(t('railsky.labels.category'))
                    ->colors([
                        'success' => 'mandatory',
                        'warning' => 'conditional',
                        'secondary' => 'optional',
                    ])
                    ->formatStateUsing(fn ($state) => ActionPlanTaskType::CATEGORIES[$state] ?? $state),
                Tables\Columns\TextColumn::make('responsible_role')
                    ->label(t('railsky.labels.default_role_short'))
                    ->formatStateUsing(fn ($state) => ActionPlanTaskType::RESPONSIBLE_ROLES[$state] ?? $state)
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('default_estimated_hours')
                    ->label(t('railsky.labels.default_hours_short'))
                    ->suffix(' h')
                    ->placeholder('-'),
                Tables\Columns\IconColumn::make('requires_approval_by_default')
                    ->label(t('railsky.labels.approval_short'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(t('railsky.fields.active'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label(t('railsky.labels.order_short'))
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label(t('railsky.labels.category'))
                    ->options(ActionPlanTaskType::CATEGORIES),
                Tables\Filters\SelectFilter::make('responsible_role')
                    ->label(t('railsky.labels.role'))
                    ->options(ActionPlanTaskType::RESPONSIBLE_ROLES),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(t('railsky.fields.active')),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActionPlanTaskTypes::route('/'),
            'create' => Pages\CreateActionPlanTaskType::route('/create'),
            'edit' => Pages\EditActionPlanTaskType::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }
}
