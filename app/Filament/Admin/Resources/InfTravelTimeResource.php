<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTravelTimeResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElement;
use App\Models\InfTravelTime;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfTravelTimeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $model = InfTravelTime::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?int $navigationSort = 53;

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.resources.travel_time.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.resources.travel_time.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.resources.travel_time.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.settings');
    }

    public static function form(Schema $schema): Schema
    {
        $elementOptions = fn () => ($line = app(InfLineAccessService::class)->getActiveLine())
            ? InfElement::where('line_id', $line->id)
                ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
                ->orderBy('km_from')->get()
                ->mapWithKeys(fn ($e) => [$e->id => "{$e->code} – {$e->name}"])
            : [];

        return $schema->schema([
            Section::make(__('railsky.infrastructure.travel_time.sections.template'))->schema([
                Grid::make(2)->schema([
                    Forms\Components\Select::make('from_element_id')
                        ->label(__('railsky.infrastructure.travel_time.fields.from_element'))
                        ->options($elementOptions)
                        ->required()
                        ->searchable(),
                    Forms\Components\Select::make('to_element_id')
                        ->label(__('railsky.infrastructure.travel_time.fields.to_element'))
                        ->options($elementOptions)
                        ->required()
                        ->searchable(),
                ]),
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('travel_time_minutes')
                        ->label(__('railsky.infrastructure.travel_time.fields.travel_time_passenger'))
                        ->required()
                        ->numeric()
                        ->minValue(1),
                    Forms\Components\TextInput::make('travel_time_freight_minutes')
                        ->label(__('railsky.infrastructure.travel_time.fields.travel_time_freight'))
                        ->numeric()
                        ->minValue(1),
                ]),
                Grid::make(2)->schema([
                    Forms\Components\DatePicker::make('valid_from')
                        ->label(__('railsky.infrastructure.timetable_price.labels.valid_from'))
                        ->required(),
                    Forms\Components\DatePicker::make('valid_to')
                        ->label(__('railsky.infrastructure.timetable_price.labels.valid_to')),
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
                Tables\Columns\TextColumn::make('fromElement.name')->label(__('railsky.infrastructure.travel_time.labels.from_short'))->searchable(),
                Tables\Columns\TextColumn::make('toElement.name')->label(__('railsky.infrastructure.timetable_price.labels.to_short'))->searchable(),
                Tables\Columns\TextColumn::make('travel_time_minutes')->label(__('railsky.infrastructure.travel_time.labels.passenger_short'))->numeric(),
                Tables\Columns\TextColumn::make('travel_time_freight_minutes')->label(__('railsky.infrastructure.travel_time.labels.freight_short'))->numeric(),
                Tables\Columns\TextColumn::make('valid_from')->label(__('railsky.infrastructure.timetable_price.labels.from_short'))->date(),
                Tables\Columns\TextColumn::make('valid_to')->label(__('railsky.infrastructure.timetable_price.labels.to_short'))->date(),
            ])
            ->defaultSort('line_id')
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
            'index' => Pages\ListInfTravelTimes::route('/'),
            'create' => Pages\CreateInfTravelTime::route('/create'),
            'edit' => Pages\EditInfTravelTime::route('/{record}/edit'),
        ];
    }
}
