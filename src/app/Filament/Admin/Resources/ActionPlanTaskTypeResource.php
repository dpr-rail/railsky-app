<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ActionPlanTaskTypeResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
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
    use HasSubscriptionAccess;

    protected static ?string $model = ActionPlanTaskType::class;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = null;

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
                Tabs::make('Aufgabentyp Details')
                    ->tabs([
                        Tabs\Tab::make('Grunddaten')
                            ->schema([
                                Section::make('Bezeichnung')
                                    ->schema([
                                        Forms\Components\TextInput::make('code')
                                            ->label('Code')
                                            ->required()
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(255)
                                            ->helperText(__('railsky.help.unique_identifier_example')),
                                        Forms\Components\TextInput::make('name')
                                            ->label('Name (Englisch)')
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('name_de')
                                            ->label('Name (Deutsch)')
                                            ->maxLength(255),
                                    ])->columns(3),

                                Section::make('Beschreibung')
                                    ->schema([
                                        Forms\Components\Textarea::make('description')
                                            ->label('Beschreibung (Englisch)')
                                            ->rows(3),
                                        Forms\Components\Textarea::make('description_de')
                                            ->label('Beschreibung (Deutsch)')
                                            ->rows(3),
                                    ])->columns(2),

                                Section::make('Konfiguration')
                                    ->schema([
                                        Forms\Components\Select::make('category')
                                            ->label('Kategorie')
                                            ->options(ActionPlanTaskType::CATEGORIES)
                                            ->default('optional'),
                                        Forms\Components\Select::make('responsible_role')
                                            ->label('Standardverantwortliche Rolle')
                                            ->options(ActionPlanTaskType::RESPONSIBLE_ROLES)
                                            ->nullable(),
                                        Forms\Components\TextInput::make('default_estimated_hours')
                                            ->label('Standard-Zeitschätzung (Stunden)')
                                            ->numeric()
                                            ->step(0.5)
                                            ->minValue(0),
                                        Forms\Components\Toggle::make('requires_approval_by_default')
                                            ->label('Standardmäßig Genehmigung erforderlich')
                                            ->default(false),
                                    ])->columns(2),

                                Section::make('Status')
                                    ->schema([
                                        Forms\Components\Toggle::make('is_active')
                                            ->label('Aktiv')
                                            ->default(true),
                                        Forms\Components\TextInput::make('sort_order')
                                            ->label('Sortierreihenfolge')
                                            ->numeric()
                                            ->default(0),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make('Standard-Bewertungskriterien')
                            ->schema([
                                Section::make('Bewertungskriterien')
                                    ->schema([
                                        Forms\Components\Repeater::make('default_verification_criteria')
                                            ->label('Standard-Bewertungskriterien')
                                            ->schema([
                                                Forms\Components\TextInput::make('criterion')
                                                    ->label('Kriterium')
                                                    ->required(),
                                                Forms\Components\Textarea::make('description')
                                                    ->label('Beschreibung')
                                                    ->rows(2),
                                                Forms\Components\Select::make('required')
                                                    ->label('Pflichtkriterium')
                                                    ->options([
                                                        true => 'Ja',
                                                        false => 'Nein',
                                                    ])
                                                    ->default(true),
                                            ])
                                            ->columns(3)
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['criterion'] ?? 'Neues Kriterium'),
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
                    ->label('Code')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('display_name')
                    ->label('Name')
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de']),
                Tables\Columns\BadgeColumn::make('category')
                    ->label('Kategorie')
                    ->colors([
                        'success' => 'mandatory',
                        'warning' => 'conditional',
                        'secondary' => 'optional',
                    ])
                    ->formatStateUsing(fn ($state) => ActionPlanTaskType::CATEGORIES[$state] ?? $state),
                Tables\Columns\TextColumn::make('responsible_role')
                    ->label('Standardrolle')
                    ->formatStateUsing(fn ($state) => ActionPlanTaskType::RESPONSIBLE_ROLES[$state] ?? $state)
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('default_estimated_hours')
                    ->label('Std. Stunden')
                    ->suffix(' h')
                    ->placeholder('-'),
                Tables\Columns\IconColumn::make('requires_approval_by_default')
                    ->label('Genehmigung')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktiv')
                    ->boolean(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Reihenfolge')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Kategorie')
                    ->options(ActionPlanTaskType::CATEGORIES),
                Tables\Filters\SelectFilter::make('responsible_role')
                    ->label('Rolle')
                    ->options(ActionPlanTaskType::RESPONSIBLE_ROLES),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Aktiv'),
            ])
            ->actions([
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
