<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfLineSectionResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Filament\Concerns\HasScopedLineField;
use App\Models\InfElement;
use App\Models\InfLineSection;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfLineSectionResource extends Resource
{
    use HasModuleAccess;
    use HasScopedLineField;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $model = InfLineSection::class;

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
        return $schema->schema(self::fields(lockLineToActiveLine: true));
    }

    /**
     * Used by the global "Streckenabschnitte" settings-page table, which manages
     * sections across all lines at once and therefore needs an unlocked line_id
     * field instead of the active-line lock used on this resource's own pages.
     */
    public static function settingsForm(Schema $schema): Schema
    {
        return $schema->schema(self::fields(lockLineToActiveLine: false));
    }

    /**
     * @return array<int, Component>
     */
    protected static function fields(bool $lockLineToActiveLine): array
    {
        $elementOptions = fn (Get $get) => InfElement::where('line_id', (int) $get('line_id'))
            ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
            ->orderBy('km_from')->get()
            ->mapWithKeys(fn ($e) => [$e->id => "{$e->code} – {$e->name}"]);

        return [
            Section::make('Streckenabschnitt')->schema([
                self::lineIdField($lockLineToActiveLine, function (Set $set) {
                    $set('from_element_id', null);
                    $set('to_element_id', null);
                }),
                Grid::make(2)->schema([
                    Forms\Components\Select::make('from_element_id')
                        ->label('Von Betriebsstelle')
                        ->options($elementOptions)
                        ->required()
                        ->searchable()
                        ->disabled(fn (Get $get) => blank($get('line_id'))),
                    Forms\Components\Select::make('to_element_id')
                        ->label('Bis Betriebsstelle')
                        ->options($elementOptions)
                        ->required()
                        ->searchable()
                        ->disabled(fn (Get $get) => blank($get('line_id'))),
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
        ];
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
            'index' => Pages\ListInfLineSections::route('/'),
            'create' => Pages\CreateInfLineSection::route('/create'),
            'edit' => Pages\EditInfLineSection::route('/{record}/edit'),
        ];
    }
}
