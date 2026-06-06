<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTravelTimeResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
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
    use HasSubscriptionAccess;

    protected static ?string $model = InfTravelTime::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?int $navigationSort = 53;

    public static function getNavigationLabel(): string
    {
        return 'Fahrzeiten-Vorlagen';
    }

    public static function getLabel(): string
    {
        return 'Fahrzeit-Vorlage';
    }

    public static function getPluralLabel(): string
    {
        return 'Fahrzeiten-Vorlagen';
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
            Section::make('Fahrzeit-Vorlage')->schema([
                Grid::make(2)->schema([
                    Forms\Components\Select::make('from_element_id')
                        ->label('Von Betriebsstelle')
                        ->options($elementOptions)
                        ->required()
                        ->searchable(),
                    Forms\Components\Select::make('to_element_id')
                        ->label('Bis Betriebsstelle')
                        ->options($elementOptions)
                        ->required()
                        ->searchable(),
                ]),
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('travel_time_minutes')
                        ->label('Fahrzeit Personenzug (Min.)')
                        ->required()
                        ->numeric()
                        ->minValue(1),
                    Forms\Components\TextInput::make('travel_time_freight_minutes')
                        ->label('Fahrzeit Güterzug (Min.)')
                        ->numeric()
                        ->minValue(1),
                ]),
                Grid::make(2)->schema([
                    Forms\Components\DatePicker::make('valid_from')
                        ->label('Gültig ab')
                        ->required(),
                    Forms\Components\DatePicker::make('valid_to')
                        ->label('Gültig bis'),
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
                Tables\Columns\TextColumn::make('fromElement.name')->label('Von')->searchable(),
                Tables\Columns\TextColumn::make('toElement.name')->label('Bis')->searchable(),
                Tables\Columns\TextColumn::make('travel_time_minutes')->label('PZ (Min.)')->numeric(),
                Tables\Columns\TextColumn::make('travel_time_freight_minutes')->label('GZ (Min.)')->numeric(),
                Tables\Columns\TextColumn::make('valid_from')->label('Ab')->date(),
                Tables\Columns\TextColumn::make('valid_to')->label('Bis')->date(),
            ])
            ->defaultSort('line_id')
            ->actions([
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
