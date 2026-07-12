<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfLevelCrossingResource\Pages;
use App\Filament\Admin\Resources\InfLevelCrossingResource\RelationManagers;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElement;
use App\Models\InfLevelCrossing;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InfLevelCrossingResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_level_crossing';

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfLevelCrossing::class;

    protected static ?int $navigationSort = 50;

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return 'heroicon-o-x-mark';
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.level_crossing.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.infrastructure');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.level_crossing.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.level_crossing.plural_label');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['line', 'element']);
        $service = app(InfLineAccessService::class);
        $activeLine = $service->getActiveLine();

        if ($activeLine) {
            $query->where('inf_line_id', $activeLine->id);
        } else {
            $accessibleIds = $service->getAccessibleLines()->pluck('id');
            $query->whereIn('inf_line_id', $accessibleIds);
        }

        return $query;
    }

    // ─── Form ─────────────────────────────────────────────────────────────

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            // Tab-Navigation via Tabs component (Filament 4)
            \Filament\Schemas\Components\Tabs::make('tabs')
                ->tabs([

                    // ── Tab 1: Stammdaten ─────────────────────────────────
                    \Filament\Schemas\Components\Tabs\Tab::make(__('railsky.infrastructure.level_crossing.tabs.master_data'))
                        ->schema([
                            Hidden::make('inf_line_id')
                                ->default(fn () => app(InfLineAccessService::class)->getActiveLine()?->id),

                            // Daten aus InfElement (read-only)
                            Section::make(__('railsky.infrastructure.level_crossing.sections.linked_infrastructure_element'))
                                ->columns(4)
                                ->schema([
                                    Placeholder::make('element_code')
                                        ->label(__('railsky.infrastructure.level_crossing.labels.element_code'))
                                        ->content(fn ($record) => $record?->element?->code ?? '–'),

                                    Placeholder::make('element_info')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.designation'))
                                        ->content(fn ($record) => $record?->element?->name ?? '–'),

                                    Placeholder::make('element_km')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.km_position'))
                                        ->content(fn ($record) => $record?->element
                                            ? 'km '.number_format((float) $record->element->km_from, 3, ',', '.')
                                            : '–'),

                                    Placeholder::make('element_state')
                                        ->label(__('railsky.labels.status'))
                                        ->content(fn ($record) => match ($record?->element?->state) {
                                            'operational' => __('railsky.infrastructure.level_crossing.options.element_operational_state.operational'),
                                            'planned' => __('railsky.infrastructure.level_crossing.options.element_operational_state.planned'),
                                            'closed' => __('railsky.infrastructure.level_crossing.options.element_operational_state.closed'),
                                            'dismantled' => __('railsky.infrastructure.level_crossing.options.element_operational_state.dismantled'),
                                            default => '–',
                                        }),
                                ])
                                ->visibleOn('edit'),

                            Section::make(__('railsky.infrastructure.level_crossing.sections.security_speed'))
                                ->columns(4)
                                ->description(__('railsky.infrastructure.level_crossing.help.road_type_managed_on_element'))
                                ->schema([
                                    Placeholder::make('road_type_display')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.road_type'))
                                        ->content(fn ($record) => $record
                                            ? (self::roadTypeOptions()[$record->road_type] ?? ($record->road_type ?? '–'))
                                            : '–')
                                        ->helperText(__('railsky.infrastructure.level_crossing.help.calc_path_from_road_type')),

                                    Placeholder::make('technical_security_display')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.technical_security'))
                                        ->content(fn ($record) => $record
                                            ? (self::technicalSecurityOptions()[$record->technical_security] ?? ($record->technical_security ?? '–'))
                                            : '–'),

                                    TextInput::make('veue_ri_kmh')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.veue_ri'))
                                        ->numeric()
                                        ->suffix('km/h')
                                        ->helperText(__('railsky.infrastructure.level_crossing.help.veue_ri_permitted_speed')),

                                    TextInput::make('veue_geri_kmh')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.veue_geri'))
                                        ->numeric()
                                        ->suffix('km/h'),
                                ]),

                            Section::make(__('railsky.infrastructure.level_crossing.sections.braking'))
                                ->schema([
                                    Toggle::make('is_in_braking_distance')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.is_in_braking_distance'))
                                        ->helperText(__('railsky.infrastructure.level_crossing.help.in_braking_distance_hint'))
                                        ->columnSpanFull(),
                                ]),

                            Section::make(__('railsky.infrastructure.level_crossing.sections.blocking_distance_road'))
                                ->columns(2)
                                ->schema([
                                    TextInput::make('blocking_distance_ldb_m')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.blocking_distance_ldb'))
                                        ->helperText(__('railsky.infrastructure.level_crossing.help.blocking_distance_ldb_hint'))
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('m'),

                                    TextInput::make('blocking_distance_rdb_m')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.blocking_distance_rdb'))
                                        ->helperText(__('railsky.infrastructure.level_crossing.help.blocking_distance_rdb_hint'))
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('m'),
                                ]),

                            Section::make(__('railsky.infrastructure.level_crossing.sections.grade_visibility'))
                                ->columns(2)
                                ->schema([
                                    TextInput::make('grade_ldb_pct')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.grade_ldb'))
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('%')
                                        ->helperText(__('railsky.infrastructure.level_crossing.help.grade_surcharge')),

                                    TextInput::make('grade_rdb_pct')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.grade_rdb'))
                                        ->numeric()
                                        ->step(0.1)
                                        ->suffix('%'),

                                    Textarea::make('visibility_reason')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.visibility_reason'))
                                        ->rows(2)
                                        ->columnSpanFull(),

                                    Select::make('traffic_load_category')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.traffic_load_category'))
                                        ->options(self::trafficLoadCategoryOptions())
                                        ->nullable(),
                                ]),
                        ]),

                    // ── Tab 3: Sichtflächen (Wizard) ──────────────────────
                    \Filament\Schemas\Components\Tabs\Tab::make(__('railsky.infrastructure.level_crossing.tabs.sight'))
                        ->schema([
                            Section::make(__('railsky.infrastructure.level_crossing.sections.sight_wizard'))
                                ->schema([
                                    \Filament\Schemas\Components\View::make('filament.admin.components.buvne-wizard-hint')
                                        ->viewData([]),
                                ]),
                        ]),

                    // ── Tab 4: BÜ-Pass ────────────────────────────────────
                    \Filament\Schemas\Components\Tabs\Tab::make(__('railsky.infrastructure.level_crossing.tabs.bue_pass'))
                        ->schema([
                            Section::make(__('railsky.infrastructure.level_crossing.sections.photos'))
                                ->columns(2)
                                ->schema([
                                    FileUpload::make('photo_1_path')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.photo').' 1')
                                        ->image()
                                        ->directory('buvne/photos')
                                        ->preserveFilenames(),

                                    FileUpload::make('photo_2_path')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.photo').' 2')
                                        ->image()
                                        ->directory('buvne/photos')
                                        ->preserveFilenames(),

                                    FileUpload::make('photo_3_path')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.photo').' 3')
                                        ->image()
                                        ->directory('buvne/photos')
                                        ->preserveFilenames(),

                                    FileUpload::make('photo_4_path')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.photo').' 4')
                                        ->image()
                                        ->directory('buvne/photos')
                                        ->preserveFilenames(),
                                ]),

                            Section::make(__('railsky.infrastructure.level_crossing.sections.site_plan'))
                                ->schema([
                                    FileUpload::make('site_plan_path')
                                        ->label(__('railsky.infrastructure.level_crossing.fields.site_plan'))
                                        ->acceptedFileTypes(['image/*', 'application/pdf'])
                                        ->directory('buvne/site-plans')
                                        ->preserveFilenames(),
                                ]),

                        ]),

                    // ── Tab 5: Bemerkungen ────────────────────────────────
                    \Filament\Schemas\Components\Tabs\Tab::make(__('railsky.infrastructure.level_crossing.tabs.remarks'))
                        ->schema([
                            Textarea::make('remarks')
                                ->label(__('railsky.infrastructure.level_crossing.fields.remarks'))
                                ->rows(4),

                            Textarea::make('notes')
                                ->label(__('railsky.infrastructure.level_crossing.fields.notes'))
                                ->rows(4),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    // ─── Table ────────────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bu_number')
                    ->label(__('railsky.infrastructure.level_crossing.fields.bu_number'))
                    ->sortable()
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('line.name')
                    ->label(__('railsky.infrastructure.level_crossing.fields.line'))
                    ->sortable()
                    ->searchable(),

                TextColumn::make('km_position')
                    ->label(__('railsky.infrastructure.level_crossing.labels.km_short'))
                    ->numeric(3)
                    ->sortable(),

                TextColumn::make('road_type')
                    ->label(__('railsky.infrastructure.level_crossing.fields.road_type'))
                    ->formatStateUsing(fn ($state) => self::roadTypeOptions()[$state] ?? $state)
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'fussweg' => 'info',
                        'privatweg', 'feldweg' => 'warning',
                        default => 'primary',
                    }),

                TextColumn::make('technical_security')
                    ->label(__('railsky.infrastructure.level_crossing.fields.technical_security'))
                    ->formatStateUsing(fn ($state) => self::technicalSecurityOptions()[$state] ?? $state)
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'ntg' => 'danger',
                        'lzg' => 'warning',
                        'halbschranken', 'schranken' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('veue_ri_kmh')
                    ->label(__('railsky.infrastructure.level_crossing.labels.veue_ri_abbr'))
                    ->suffix(' km/h')
                    ->sortable(),

                TextColumn::make('veue_geri_kmh')
                    ->label(__('railsky.infrastructure.level_crossing.labels.veue_geri_abbr'))
                    ->suffix(' km/h')
                    ->sortable(),

                TextColumn::make('designation')
                    ->label(__('railsky.infrastructure.level_crossing.fields.designation'))
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('element.state')
                    ->label(__('railsky.labels.status'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'operational' => __('railsky.infrastructure.level_crossing.options.element_operational_state.operational'),
                        'planned' => __('railsky.infrastructure.level_crossing.options.element_operational_state.planned'),
                        'closed' => __('railsky.infrastructure.level_crossing.options.element_operational_state.closed'),
                        'dismantled' => __('railsky.infrastructure.level_crossing.options.element_operational_state.dismantled'),
                        default => '–',
                    })
                    ->color(fn ($state) => match ($state) {
                        'operational' => 'success',
                        'planned' => 'info',
                        'closed' => 'warning',
                        'dismantled' => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(),
            ])
            ->defaultSort('km_position')
            ->filters([
                SelectFilter::make('inf_line_id')
                    ->label(__('railsky.infrastructure.level_crossing.fields.line'))
                    ->relationship('line', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('technical_security')
                    ->label(__('railsky.infrastructure.level_crossing.fields.technical_security'))
                    ->options(self::technicalSecurityOptions()),

                SelectFilter::make('road_type')
                    ->label(__('railsky.infrastructure.level_crossing.fields.road_type'))
                    ->options(self::roadTypeOptions()),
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
            ]);
    }

    // ─── Relation Managers ────────────────────────────────────────────────

    public static function getRelationManagers(): array
    {
        return [
            RelationManagers\SightMeasurementsRelationManager::class,
            RelationManagers\SignsRelationManager::class,
            RelationManagers\TrafficCountsRelationManager::class,
            RelationManagers\LogEntriesRelationManager::class,
        ];
    }

    // ─── Pages ────────────────────────────────────────────────────────────

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfLevelCrossings::route('/'),
            'create' => Pages\CreateInfLevelCrossing::route('/create'),
            'edit' => Pages\EditInfLevelCrossing::route('/{record}/edit'),
        ];
    }

    // ─── Option arrays ────────────────────────────────────────────────────

    public static function roadTypeOptions(): array
    {
        return [
            InfLevelCrossing::ROAD_TYPE_BUNDESSTRASSE => __('railsky.infrastructure.level_crossing.road_types.bundesstrasse'),
            InfLevelCrossing::ROAD_TYPE_LANDESSTRASSE => __('railsky.infrastructure.level_crossing.road_types.landesstrasse'),
            InfLevelCrossing::ROAD_TYPE_KREISSTRASSE => __('railsky.infrastructure.level_crossing.road_types.kreisstrasse'),
            InfLevelCrossing::ROAD_TYPE_GEMEINDESTRASSE => __('railsky.infrastructure.level_crossing.road_types.gemeindestrasse'),
            InfLevelCrossing::ROAD_TYPE_WIRTSCHAFTSWEG_OEFFENTLICH => __('railsky.infrastructure.level_crossing.road_types.wirtschaftsweg_oeffentlich'),
            InfLevelCrossing::ROAD_TYPE_WIRTSCHAFTSWEG_PRIVAT => __('railsky.infrastructure.level_crossing.road_types.wirtschaftsweg_privat'),
            InfLevelCrossing::ROAD_TYPE_PRIVATWEG => __('railsky.infrastructure.level_crossing.road_types.privatweg'),
            InfLevelCrossing::ROAD_TYPE_FELDWEG => __('railsky.infrastructure.level_crossing.road_types.feldweg'),
            InfLevelCrossing::ROAD_TYPE_FUSSWEG => __('railsky.infrastructure.level_crossing.road_types.fussweg'),
            InfLevelCrossing::ROAD_TYPE_SONSTIGER => __('railsky.infrastructure.level_crossing.road_types.sonstiger'),
        ];
    }

    public static function technicalSecurityOptions(): array
    {
        return [
            InfLevelCrossing::SECURITY_NTG => __('railsky.infrastructure.level_crossing.security_types.ntg'),
            InfLevelCrossing::SECURITY_LZG => __('railsky.infrastructure.level_crossing.security_types.lzg'),
            InfLevelCrossing::SECURITY_HALBSCHRANKEN => __('railsky.infrastructure.level_crossing.security_types.halbschranken'),
            InfLevelCrossing::SECURITY_SCHRANKEN => __('railsky.infrastructure.level_crossing.security_types.schranken'),
            InfLevelCrossing::SECURITY_BESETZT => __('railsky.infrastructure.level_crossing.security_types.besetzt'),
            InfLevelCrossing::SECURITY_SONSTIGE => __('railsky.infrastructure.level_crossing.security_types.sonstige'),
        ];
    }

    public static function trafficLoadCategoryOptions(): array
    {
        return [
            'gering' => __('railsky.infrastructure.level_crossing.traffic_load.gering'),
            'mittel' => __('railsky.infrastructure.level_crossing.traffic_load.mittel'),
            'hoch' => __('railsky.infrastructure.level_crossing.traffic_load.hoch'),
            'sehr_hoch' => __('railsky.infrastructure.level_crossing.traffic_load.sehr_hoch'),
        ];
    }
}
