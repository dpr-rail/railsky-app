<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfGlmImportModelResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfGlmImportModel;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * GLM Import Model Resource — Configure file format and sensor mappings.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmImportModelResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = InfGlmImportModel::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_track_geometry';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?int $navigationSort = 10;

    public static function getNavigationLabel(): string
    {
        return __('railsky.track_geometry.import_model.plural_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.track_geometry.import_model.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.track_geometry.import_model.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.track_geometry.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('railsky.fields.general'))
                ->columnSpanFull()
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label(__('railsky.fields.name'))
                        ->required()
                        ->maxLength(255),
                    Forms\Components\Textarea::make('description')
                        ->label(__('railsky.fields.description'))
                        ->rows(2)
                        ->columnSpanFull(),
                    Forms\Components\Toggle::make('is_active')
                        ->label(__('railsky.fields.is_active'))
                        ->default(true),
                ])->columns(2),

            Section::make(__('railsky.track_geometry.sections.file_format'))
                ->columnSpanFull()
                ->schema([
                    Forms\Components\Select::make('separator')
                        ->label(__('railsky.track_geometry.labels.separator'))
                        ->options([
                            ';' => 'Semikolon (;)',
                            ',' => 'Komma (,)',
                            '\t' => 'Tab',
                        ])
                        ->default(';')
                        ->required(),
                    Forms\Components\Select::make('decimal_separator')
                        ->label(__('railsky.track_geometry.labels.decimal_separator'))
                        ->options([
                            '.' => 'Punkt (.)',
                            ',' => 'Komma (,)',
                        ])
                        ->default('.')
                        ->required(),
                    Forms\Components\TextInput::make('header_rows_skip')
                        ->label(__('railsky.track_geometry.labels.header_rows_skip'))
                        ->integer()
                        ->default(0)
                        ->minValue(0)
                        ->required(),
                    Forms\Components\Select::make('file_encoding')
                        ->label(__('railsky.track_geometry.labels.file_encoding'))
                        ->options([
                            'UTF-8' => 'UTF-8',
                            'ISO-8859-1' => 'ISO-8859-1 (Latin-1)',
                            'Windows-1252' => 'Windows-1252',
                        ])
                        ->default('UTF-8')
                        ->required(),
                ])->columns(1),

            Section::make(__('railsky.track_geometry.sections.distance_gps'))
                ->columnSpanFull()
                ->schema([
                    Forms\Components\TextInput::make('distance_column_index')
                        ->label(__('railsky.track_geometry.labels.distance_column_index'))
                        ->helperText(__('railsky.track_geometry.help.column_index'))
                        ->integer()
                        ->nullable()
                        ->minValue(0),
                    Forms\Components\Select::make('distance_unit')
                        ->label(__('railsky.track_geometry.labels.distance_unit'))
                        ->options([
                            'm' => __('railsky.track_geometry.options.distance_unit.m'),
                            'km' => __('railsky.track_geometry.options.distance_unit.km'),
                        ])
                        ->default('m')
                        ->required(),
                    Forms\Components\TextInput::make('gps_lat_column_index')
                        ->label(__('railsky.track_geometry.labels.gps_lat_column_index'))
                        ->integer()
                        ->nullable()
                        ->minValue(0),
                    Forms\Components\TextInput::make('gps_lng_column_index')
                        ->label(__('railsky.track_geometry.labels.gps_lng_column_index'))
                        ->integer()
                        ->nullable()
                        ->minValue(0),
                    Forms\Components\TextInput::make('gps_combined_column_index')
                        ->label(__('railsky.track_geometry.labels.gps_combined_column_index'))
                        ->helperText(__('railsky.track_geometry.help.gps_combined_column_index'))
                        ->integer()
                        ->nullable()
                        ->minValue(0),
                    Forms\Components\Select::make('gps_format')
                        ->label(__('railsky.track_geometry.labels.gps_format'))
                        ->options([
                            'decimal' => __('railsky.track_geometry.options.gps_format.decimal'),
                            'ddmm' => __('railsky.track_geometry.options.gps_format.ddmm'),
                        ])
                        ->default('decimal')
                        ->required(),
                ])->columns(1),

            Section::make(__('railsky.track_geometry.sections.event_columns'))
                ->columnSpanFull()
                ->schema([
                    Forms\Components\TextInput::make('ereignis_column_index')
                        ->label(__('railsky.track_geometry.labels.ereignis_column_index'))
                        ->helperText(__('railsky.track_geometry.help.column_index'))
                        ->integer()
                        ->nullable()
                        ->minValue(0),
                    Forms\Components\TextInput::make('kommentar_column_index')
                        ->label(__('railsky.track_geometry.labels.kommentar_column_index'))
                        ->helperText(__('railsky.track_geometry.help.column_index'))
                        ->integer()
                        ->nullable()
                        ->minValue(0),
                    Forms\Components\TextInput::make('status_column_index')
                        ->label(__('railsky.track_geometry.labels.status_column_index'))
                        ->helperText(__('railsky.track_geometry.help.status_column_index'))
                        ->integer()
                        ->nullable()
                        ->minValue(0),
                ])->columns(1)->collapsible(),

            Section::make(__('railsky.track_geometry.sections.sensors'))
                ->columnSpanFull()
                ->schema([
                    Forms\Components\Repeater::make('sensors')
                        ->label('')
                        ->relationship('sensors')
                        ->schema([
                            Section::make(fn (\Filament\Schemas\Components\Utilities\Get $get): string => trim(($get('name') ?? '').($get('code') ? ' ('.$get('code').')' : ''))
                                ?: __('railsky.track_geometry.sensor.label')
                            )
                                ->extraAttributes(['style' => 'background-color: #f3f4f6;'])
                                ->collapsible()
                                ->collapsed()
                                ->schema([
                                    Forms\Components\TextInput::make('code')
                                        ->label(__('railsky.labels.code'))
                                        ->required()
                                        ->maxLength(50),
                                    Forms\Components\TextInput::make('name')
                                        ->label(__('railsky.fields.name'))
                                        ->required()
                                        ->maxLength(100),
                                    Forms\Components\TextInput::make('unit')
                                        ->label(__('railsky.track_geometry.labels.unit'))
                                        ->nullable()
                                        ->maxLength(30),
                                    Forms\Components\TextInput::make('column_index')
                                        ->label(__('railsky.track_geometry.labels.column_index'))
                                        ->helperText(__('railsky.track_geometry.help.column_index'))
                                        ->integer()
                                        ->required()
                                        ->minValue(0),
                                    Forms\Components\TextInput::make('sort_order')
                                        ->label(__('railsky.fields.sort_order'))
                                        ->integer()
                                        ->default(0),
                                    Forms\Components\TextInput::make('chart_group')
                                        ->label(__('railsky.track_geometry.sensor.labels.chart_group'))
                                        ->helperText(__('railsky.track_geometry.sensor.help.chart_group'))
                                        ->nullable()
                                        ->maxLength(50),
                                    Forms\Components\TextInput::make('scale_divisor')
                                        ->label(__('railsky.track_geometry.sensor.labels.scale_divisor'))
                                        ->helperText(__('railsky.track_geometry.sensor.help.scale_divisor'))
                                        ->numeric()
                                        ->required()
                                        ->default(1.0)
                                        ->minValue(0.0001),
                                    Forms\Components\Toggle::make('display_negate')
                                        ->label(__('railsky.track_geometry.sensor.labels.display_negate'))
                                        ->default(false),
                                    Forms\Components\Toggle::make('default_visible')
                                        ->label(__('railsky.track_geometry.sensor.labels.default_visible'))
                                        ->default(true),
                                    Forms\Components\Toggle::make('include_in_defect_analysis')
                                        ->label(__('railsky.track_geometry.sensor.labels.include_in_defect_analysis'))
                                        ->helperText(__('railsky.track_geometry.sensor.help.include_in_defect_analysis'))
                                        ->default(true),
                                    Forms\Components\TextInput::make('display_min')
                                        ->label(__('railsky.track_geometry.sensor.labels.display_min'))
                                        ->helperText(__('railsky.track_geometry.sensor.help.display_min'))
                                        ->numeric()
                                        ->nullable(),
                                    Forms\Components\TextInput::make('display_max')
                                        ->label(__('railsky.track_geometry.sensor.labels.display_max'))
                                        ->helperText(__('railsky.track_geometry.sensor.help.display_max'))
                                        ->numeric()
                                        ->nullable(),

                                    Forms\Components\Repeater::make('thresholds')
                                        ->label(__('railsky.track_geometry.threshold.plural_label'))
                                        ->relationship('thresholds')
                                        ->schema([
                                            Forms\Components\TextInput::make('label')
                                                ->label(__('railsky.fields.name'))
                                                ->required()
                                                ->maxLength(100),
                                            Forms\Components\Select::make('severity')
                                                ->label(__('railsky.track_geometry.threshold.labels.severity'))
                                                ->options([
                                                    'ok' => __('railsky.track_geometry.threshold.severity.ok'),
                                                    'warning' => __('railsky.track_geometry.threshold.severity.warning'),
                                                    'critical' => __('railsky.track_geometry.threshold.severity.critical'),
                                                ])
                                                ->default('ok')
                                                ->required(),
                                            Forms\Components\ColorPicker::make('color')
                                                ->label(__('railsky.track_geometry.threshold.labels.color'))
                                                ->default('#10B981'),
                                            Forms\Components\TextInput::make('min_value')
                                                ->label(__('railsky.track_geometry.threshold.labels.min_value'))
                                                ->numeric()
                                                ->nullable(),
                                            Forms\Components\TextInput::make('max_value')
                                                ->label(__('railsky.track_geometry.threshold.labels.max_value'))
                                                ->numeric()
                                                ->nullable(),
                                            Forms\Components\TextInput::make('sort_order')
                                                ->label(__('railsky.fields.sort_order'))
                                                ->integer()
                                                ->default(0),
                                        ])
                                        ->columns(1)
                                        ->collapsible()
                                        ->orderColumn('sort_order')
                                        ->columnSpanFull(),
                                ]),
                        ])
                        ->columns(1)
                        ->reorderable('sort_order')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.fields.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('separator')
                    ->label(__('railsky.track_geometry.labels.separator'))
                    ->badge(),
                Tables\Columns\TextColumn::make('header_rows_skip')
                    ->label(__('railsky.track_geometry.labels.header_rows_skip'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('sensors_count')
                    ->label(__('railsky.track_geometry.sensor.plural_label'))
                    ->counts('sensors'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.fields.is_active'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('railsky.fields.updated_at'))
                    ->dateTime('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('railsky.fields.is_active')),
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
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfGlmImportModels::route('/'),
            'create' => Pages\CreateInfGlmImportModel::route('/create'),
            'edit' => Pages\EditInfGlmImportModel::route('/{record}/edit'),
            'preview' => Pages\InfGlmImportPreviewPage::route('/{record}/preview'),
        ];
    }
}
