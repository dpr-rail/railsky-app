<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfLineSectionResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfElement;
use App\Models\InfLineSection;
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

class InfLineSectionResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = InfLineSection::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?int $navigationSort = 52;

    public static function getNavigationLabel(): string
    {
        return 'Streckenabschnitte';
    }

    public static function getLabel(): string
    {
        return 'Streckenabschnitt';
    }

    public static function getPluralLabel(): string
    {
        return 'Streckenabschnitte';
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
            Section::make('Streckenabschnitt')->schema([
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
                    Forms\Components\Toggle::make('is_single_track')
                        ->label('Eingleisig')
                        ->default(true),
                    Forms\Components\TextInput::make('sort_order')
                        ->label('Reihenfolge')
                        ->numeric()
                        ->default(0),
                ]),
                Forms\Components\Placeholder::make('length_info')
                    ->label('Länge (km)')
                    ->content('Wird automatisch aus den km-Positionen der Betriebsstellen berechnet.')
                    ->columnSpanFull(),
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
                Tables\Columns\IconColumn::make('is_single_track')->label('Eingleisig')->boolean(),
                Tables\Columns\TextColumn::make('length_km')->label('Länge (km)')->numeric(3),
                Tables\Columns\TextColumn::make('sort_order')->label('#')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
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
            'index' => Pages\ListInfLineSections::route('/'),
            'create' => Pages\CreateInfLineSection::route('/create'),
            'edit' => Pages\EditInfLineSection::route('/{record}/edit'),
        ];
    }
}
