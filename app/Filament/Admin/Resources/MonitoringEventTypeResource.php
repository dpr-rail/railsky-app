<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\MonitoringEventTypeResource\Pages;
use App\Models\MonitoringEventType;
use Spatie\Permission\Models\Role;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;

class MonitoringEventTypeResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = MonitoringEventType::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-calendar";

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.monitoring_event_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.monitoring_event_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.monitoring_event_type.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Event Type Details')
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->alphaDash(),
                        Forms\Components\TextInput::make('name')
                            ->label('Name (English)')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label('Name (German)')
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label('Description (English)')
                            ->rows(3),
                        Forms\Components\Textarea::make('description_de')
                            ->label('Description (German)')
                            ->rows(3),
                    ])->columns(2),

                Section::make('Visibility Rules')
                    ->schema([
                        Forms\Components\Select::make('visible_to_roles')
                            ->label('Visible to Roles')
                            ->multiple()
                            ->options(Role::pluck('name', 'id')->toArray())
                            ->helperText(__('railsky.help.visible_to_all_roles')),
                    ]),

                Section::make('Default Evaluation Criteria')
                    ->schema([
                        Forms\Components\Repeater::make('default_evaluation_criteria')
                            ->label('Default Evaluation Criteria')
                            ->schema([
                                Forms\Components\TextInput::make('criterion')
                                    ->label('Criterion')
                                    ->required(),
                                Forms\Components\Select::make('rating_type')
                                    ->label('Rating Type')
                                    ->options([
                                        'numeric' => 'Numeric Scale (1-10)',
                                        'likert_5' => 'Likert 5-Point Scale',
                                        'performance' => 'Performance Scale',
                                        'presence' => 'Present/Not Present',
                                        'custom' => 'Custom Scale',
                                    ])
                                    ->default('numeric')
                                    ->reactive(),
                                Forms\Components\KeyValue::make('custom_scale_options')
                                    ->label('Custom Scale Options')
                                    ->keyLabel('Value')
                                    ->valueLabel('Label')
                                    ->visible(fn ($get) => $get('rating_type') === 'custom')
                                    ->default([
                                        '5' => 'Excellent',
                                        '4' => 'Good',
                                        '3' => 'Satisfactory',
                                        '2' => 'Needs Improvement',
                                        '1' => 'Unacceptable'
                                    ]),
                                Forms\Components\TextInput::make('weight')
                                    ->label('Weight (%)')
                                    ->numeric()
                                    ->default(100),
                                Forms\Components\Textarea::make('description')
                                    ->label('Description')
                                    ->rows(2),
                            ])
                            ->columns(2)
                            ->collapsible(),
                    ]),

                Section::make('Configuration')
                    ->schema([
                        Forms\Components\Toggle::make('requires_location')
                            ->label('Requires Location')
                            ->default(false),
                        Forms\Components\Toggle::make('requires_documentation')
                            ->label('Requires Documentation')
                            ->default(false),
                        Forms\Components\Toggle::make('allows_scoring')
                            ->label('Allows Scoring')
                            ->default(true),
                        Forms\Components\TextInput::make('default_max_score')
                            ->label('Default Max Score')
                            ->numeric()
                            ->step(0.1)
                            ->default(100),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Sort Order')
                            ->numeric()
                            ->default(0),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ])->columns(2),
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
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name_de')
                    ->label('Name (German)')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\IconColumn::make('requires_location')
                    ->label('Location Required')
                    ->boolean(),
                Tables\Columns\IconColumn::make('requires_documentation')
                    ->label('Documentation Required')
                    ->boolean(),
                Tables\Columns\IconColumn::make('allows_scoring')
                    ->label('Scoring Allowed')
                    ->boolean(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('Active'),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Sort Order')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        '1' => 'Active',
                        '0' => 'Inactive',
                    ])
            ])
            ->actions([
                Actions\ViewAction::make(),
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

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMonitoringEventTypes::route('/'),
            'create' => Pages\CreateMonitoringEventType::route('/create'),
            'view' => Pages\ViewMonitoringEventType::route('/{record}'),
            'edit' => Pages\EditMonitoringEventType::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', auth()->user()?->tenant_id);
    }
}