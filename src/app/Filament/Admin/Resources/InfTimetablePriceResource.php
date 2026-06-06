<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTimetablePriceResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfTimetablePrice;
use App\Models\InfTrainPath;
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

class InfTimetablePriceResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = InfTimetablePrice::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-currency-euro';

    protected static ?int $navigationSort = 54;

    public static function getNavigationLabel(): string
    {
        return 'Trassenentgelte';
    }

    public static function getLabel(): string
    {
        return 'Trassenentgelt';
    }

    public static function getPluralLabel(): string
    {
        return 'Trassenentgelte';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.settings');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Trassenentgelt-Konfiguration')->schema([
                Grid::make(2)->schema([
                    Forms\Components\Select::make('train_type')
                        ->label('Zugtyp (leer = alle)')
                        ->options(InfTrainPath::getTrainTypeOptions())
                        ->nullable()
                        ->placeholder('Alle Zugtypen'),
                ]),
                Grid::make(3)->schema([
                    Forms\Components\TextInput::make('price_per_km')
                        ->label('Preis pro km (€)')
                        ->required()
                        ->numeric()
                        ->step(0.0001)
                        ->prefix('€'),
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
                Tables\Columns\TextColumn::make('train_type')->label('Zugtyp')->placeholder('Alle'),
                Tables\Columns\TextColumn::make('price_per_km')->label('€/km')->money('EUR', 4),
                Tables\Columns\TextColumn::make('valid_from')->label('Ab')->date(),
                Tables\Columns\TextColumn::make('valid_to')->label('Bis')->date()->placeholder('–'),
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
            'index' => Pages\ListInfTimetablePrices::route('/'),
            'create' => Pages\CreateInfTimetablePrice::route('/create'),
            'edit' => Pages\EditInfTimetablePrice::route('/{record}/edit'),
        ];
    }
}
