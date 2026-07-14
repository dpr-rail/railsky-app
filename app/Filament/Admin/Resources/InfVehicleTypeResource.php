<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfVehicleTypeResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfVehicleType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfVehicleTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfVehicleType::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 45;

    public static function getNavigationLabel(): string
    {
        return __('railsky.vehicle_types.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.vehicle_types.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.vehicle_types.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.group');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('railsky.vehicle_types.sections.basic'))->schema([
                Grid::make(3)->schema([
                    Forms\Components\TextInput::make('code')
                        ->label('Code')
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('name')
                        ->label(__('railsky.vehicle_types.fields.name'))
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(2),
                    Forms\Components\TextInput::make('name_de')
                        ->label('Name (Deutsch)')
                        ->maxLength(255)
                        ->columnSpan(2),
                ]),
                Grid::make(3)->schema([
                    Forms\Components\TextInput::make('manufacturer')
                        ->label(__('railsky.vehicle_types.fields.manufacturer'))
                        ->maxLength(100),
                    Forms\Components\Select::make('vehicle_category')
                        ->label(__('railsky.vehicle_types.fields.vehicle_category'))
                        ->options([
                            'dmu' => __('railsky.vehicle_types.categories.dmu'),
                            'emu' => __('railsky.vehicle_types.categories.emu'),
                            'loco_electric' => __('railsky.vehicle_types.categories.loco_electric'),
                            'loco_diesel' => __('railsky.vehicle_types.categories.loco_diesel'),
                            'passenger_car' => __('railsky.vehicle_types.categories.passenger_car'),
                            'freight' => __('railsky.vehicle_types.categories.freight'),
                        ]),
                    Forms\Components\Toggle::make('is_active')
                        ->label(__('railsky.vehicle_types.fields.is_active'))
                        ->default(true),
                ]),
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('source')
                        ->label(__('railsky.vehicle_types.fields.source'))
                        ->maxLength(100),
                    Forms\Components\Textarea::make('notes')
                        ->label(__('railsky.vehicle_types.fields.notes'))
                        ->rows(2),
                ]),
            ]),

            Section::make(__('railsky.vehicle_types.sections.mass'))->schema([
                Grid::make(4)->schema([
                    Forms\Components\TextInput::make('mass_t')
                        ->label(__('railsky.vehicle_types.fields.mass_t'))
                        ->required()
                        ->numeric()
                        ->minValue(0.1)
                        ->suffix('t'),
                    Forms\Components\TextInput::make('rotating_mass_factor_percent')
                        ->label(__('railsky.vehicle_types.fields.rotating_mass_factor_percent'))
                        ->numeric()
                        ->default(8.0)
                        ->minValue(0)
                        ->maxValue(30)
                        ->suffix('%'),
                    Forms\Components\TextInput::make('max_speed_kmh')
                        ->label(__('railsky.vehicle_types.fields.max_speed_kmh'))
                        ->required()
                        ->integer()
                        ->minValue(1)
                        ->suffix('km/h'),
                    Forms\Components\TextInput::make('power_kw')
                        ->label(__('railsky.vehicle_types.fields.power_kw'))
                        ->integer()
                        ->minValue(0)
                        ->suffix('kW'),
                ]),
            ]),

            Section::make(__('railsky.vehicle_types.sections.davis'))
                ->description('W = A + B·v + C·v²  [kN, v in km/h]')
                ->schema([
                    Grid::make(3)->schema([
                        Forms\Components\TextInput::make('davis_a')
                            ->label('A')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->suffix('kN'),
                        Forms\Components\TextInput::make('davis_b')
                            ->label('B')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->suffix('kN/(km/h)'),
                        Forms\Components\TextInput::make('davis_c')
                            ->label('C')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->suffix('kN/(km/h)²'),
                    ]),
                ]),

            Section::make(__('railsky.vehicle_types.sections.braking'))->schema([
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('service_brake_deceleration_mss')
                        ->label(__('railsky.vehicle_types.fields.service_brake_deceleration_mss'))
                        ->required()
                        ->numeric()
                        ->default(0.6)
                        ->minValue(0.1)
                        ->maxValue(5.0)
                        ->suffix('m/s²'),
                    Forms\Components\TextInput::make('emergency_brake_deceleration_mss')
                        ->label(__('railsky.vehicle_types.fields.emergency_brake_deceleration_mss'))
                        ->numeric()
                        ->minValue(0.1)
                        ->maxValue(5.0)
                        ->suffix('m/s²'),
                ]),
            ]),

            Section::make(__('railsky.vehicle_types.sections.traction_curve'))
                ->description(t('railsky.vehicle_types.fields.traction_curve_hint'))
                ->schema([
                    Forms\Components\Repeater::make('traction_curve_data')
                        ->label('')
                        ->schema([
                            Forms\Components\TextInput::make('v_kmh')
                                ->label('v (km/h)')
                                ->required()
                                ->integer()
                                ->minValue(0)
                                ->columnSpan(1),
                            Forms\Components\TextInput::make('f_kn')
                                ->label('F (kN)')
                                ->required()
                                ->numeric()
                                ->minValue(0)
                                ->columnSpan(1),
                        ])
                        ->columns(2)
                        ->addActionLabel(__('railsky.vehicle_types.actions.add_curve_point'))
                        ->reorderable()
                        ->collapsible()
                        ->defaultItems(0),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('display_name')
                    ->label(__('railsky.vehicle_types.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),
                Tables\Columns\TextColumn::make('vehicle_category')
                    ->label(__('railsky.vehicle_types.fields.vehicle_category'))
                    ->formatStateUsing(fn ($state) => __("railsky.vehicle_types.categories.{$state}", [], 'de') ?: $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('mass_t')
                    ->label(__('railsky.vehicle_types.fields.mass_t'))
                    ->suffix(' t')
                    ->sortable(),
                Tables\Columns\TextColumn::make('max_speed_kmh')
                    ->label(__('railsky.vehicle_types.fields.max_speed_kmh'))
                    ->suffix(' km/h')
                    ->sortable(),
                Tables\Columns\TextColumn::make('power_kw')
                    ->label('kW')
                    ->suffix(' kW')
                    ->sortable(),
                Tables\Columns\TextColumn::make('source')
                    ->label(__('railsky.vehicle_types.fields.source'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.vehicle_types.fields.is_active'))
                    ->boolean(),
            ])
            ->defaultSort('code')
            ->filters([
                Tables\Filters\SelectFilter::make('vehicle_category')
                    ->label(__('railsky.vehicle_types.fields.vehicle_category'))
                    ->options([
                        'dmu' => __('railsky.vehicle_types.categories.dmu'),
                        'emu' => __('railsky.vehicle_types.categories.emu'),
                        'loco_electric' => __('railsky.vehicle_types.categories.loco_electric'),
                        'loco_diesel' => __('railsky.vehicle_types.categories.loco_diesel'),
                        'passenger_car' => __('railsky.vehicle_types.categories.passenger_car'),
                        'freight' => __('railsky.vehicle_types.categories.freight'),
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('railsky.vehicle_types.fields.is_active')),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfVehicleTypes::route('/'),
            'create' => Pages\CreateInfVehicleType::route('/create'),
            'edit' => Pages\EditInfVehicleType::route('/{record}/edit'),
        ];
    }
}
