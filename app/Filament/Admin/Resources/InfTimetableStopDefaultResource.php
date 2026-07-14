<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTimetableStopDefaultResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElement;
use App\Models\InfStopType;
use App\Models\InfTimetableStopDefault;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfTimetableStopDefaultResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $model = InfTimetableStopDefault::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?int $navigationSort = 56;

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.resources.timetable_stop_default.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.resources.timetable_stop_default.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.resources.timetable_stop_default.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.settings');
    }

    public static function form(Schema $schema): Schema
    {
        $elementOptions = function () {
            $line = app(InfLineAccessService::class)->getActiveLine();
            if (! $line) {
                return [];
            }

            return InfElement::where('line_id', $line->id)
                ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
                ->orderBy('km_from')
                ->get()
                ->mapWithKeys(fn ($e) => [$e->id => "{$e->code} – {$e->name}"]);
        };

        return $schema->schema([
            Section::make(__('railsky.infrastructure.timetable_stop_default.sections.stop_config'))->schema([
                Forms\Components\Select::make('element_id')
                    ->label(__('railsky.infrastructure.speed_restrictions.labels.operational_point'))
                    ->options($elementOptions)
                    ->required()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('default_platform', null)),

                Grid::make(3)->schema([
                    Forms\Components\Select::make('direction')
                        ->label(__('railsky.infrastructure.labels.direction'))
                        ->options([
                            InfTimetableStopDefault::DIRECTION_ASCENDING => __('railsky.infrastructure.timetable_stop_default.fields.direction_ascending_km'),
                            InfTimetableStopDefault::DIRECTION_DESCENDING => __('railsky.infrastructure.timetable_stop_default.fields.direction_descending_km'),
                            InfTimetableStopDefault::DIRECTION_BOTH => __('railsky.infrastructure.labels.both'),
                        ])
                        ->required()
                        ->default(InfTimetableStopDefault::DIRECTION_BOTH),

                    Forms\Components\Select::make('stop_type_id')
                        ->label(__('railsky.infrastructure.timetable_stop_default.fields.default_stop_type'))
                        ->options(
                            InfStopType::active()->orderBy('sort_order')->get()
                                ->mapWithKeys(fn ($t) => [$t->id => "{$t->code} – {$t->label_de}"])
                        )
                        ->nullable()
                        ->searchable()
                        ->placeholder(__('railsky.infrastructure.timetable_stop_default.labels.none_option')),

                    Forms\Components\Select::make('default_platform')
                        ->label(__('railsky.infrastructure.timetable_stop_default.fields.default_platform'))
                        ->placeholder(__('railsky.infrastructure.timetable_stop_default.labels.no_default_option'))
                        ->nullable()
                        ->options(fn (Get $get) => InfElement::where('parent_id', (int) $get('element_id'))
                            ->whereHas('elementType', fn ($q) => $q->where('code', 'track'))
                            ->orderBy('code')
                            ->get()
                            ->mapWithKeys(fn ($t) => [$t->code => $t->code.($t->name ? " – {$t->name}" : '')])
                        )
                        ->searchable(),
                ]),

                Grid::make(2)->schema([
                    Forms\Components\Toggle::make('is_active')
                        ->label(__('railsky.labels.active'))
                        ->default(true),
                    Forms\Components\TextInput::make('sort_order')
                        ->label(__('railsky.labels.sort_order'))
                        ->numeric()
                        ->default(0),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where(
                'line_id', app(InfLineAccessService::class)->getActiveLine()?->id
            ))
            ->columns([
                Tables\Columns\TextColumn::make('element.code')
                    ->label(__('railsky.infrastructure.timetable_stop_default.labels.bs_short'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('element.name')
                    ->label(__('railsky.infrastructure.speed_restrictions.labels.operational_point'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('direction')
                    ->label(__('railsky.infrastructure.labels.direction'))
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'ascending' => __('railsky.infrastructure.timetable_stop_default.options.direction_display.ascending'),
                        'descending' => __('railsky.infrastructure.timetable_stop_default.options.direction_display.descending'),
                        'both' => __('railsky.infrastructure.timetable_stop_default.options.direction_display.both'),
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('stopType.code')
                    ->label(__('railsky.infrastructure.timetable_stop_default.labels.stop_type_short'))
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('default_platform')
                    ->label(__('railsky.infrastructure.timetable_stop_default.labels.platform_short'))
                    ->placeholder('—'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.labels.active'))
                    ->boolean(),
            ])
            ->defaultSort('sort_order')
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
            'index' => Pages\ListInfTimetableStopDefaults::route('/'),
            'create' => Pages\CreateInfTimetableStopDefault::route('/create'),
            'edit' => Pages\EditInfTimetableStopDefault::route('/{record}/edit'),
        ];
    }
}
