<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfSectionKeyResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElement;
use App\Models\InfLineSection;
use App\Models\InfSectionKey;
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

class InfSectionKeyResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $model = InfSectionKey::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static ?int $navigationSort = 56;

    public static function getNavigationLabel(): string
    {
        return 'Streckenschlüssel';
    }

    public static function getLabel(): string
    {
        return 'Streckenschlüssel';
    }

    public static function getPluralLabel(): string
    {
        return 'Streckenschlüssel';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.settings');
    }

    public static function form(Schema $schema): Schema
    {
        $lineId = fn () => app(InfLineAccessService::class)->getActiveLine()?->id;

        $elementOptions = fn () => ($id = app(InfLineAccessService::class)->getActiveLine()?->id)
            ? InfElement::where('line_id', $id)
                ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
                ->orderBy('km_from')->get()
                ->mapWithKeys(fn ($e) => [$e->id => "{$e->code} – {$e->name}"])
            : [];

        $sectionOptions = fn () => ($id = app(InfLineAccessService::class)->getActiveLine()?->id)
            ? InfLineSection::where('line_id', $id)
                ->with(['fromElement', 'toElement'])
                ->orderBy('sort_order')
                ->get()
                ->mapWithKeys(fn ($s) => [
                    $s->id => ($s->fromElement?->name ?? '?').' → '.($s->toElement?->name ?? '?')
                        .($s->is_single_track ? ' [Eingleisig]' : ''),
                ])
            : [];

        return $schema->schema([
            Section::make('Streckenschlüssel')->schema([
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('code')
                        ->label('Schlüsselbezeichnung')
                        ->required()
                        ->maxLength(50),
                    Forms\Components\TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(255),
                ]),
                Grid::make(2)->schema([
                    Forms\Components\Select::make('home_station_element_id')
                        ->label('Grundstellung (Betriebsstelle)')
                        ->options($elementOptions)
                        ->required()
                        ->searchable(),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktiv')
                        ->default(true),
                ]),
            ]),
            Section::make('Abschnitt-Abdeckung')
                ->description('Welche Streckenabschnitte werden durch diesen Schlüssel gesichert?')
                ->schema([
                    Forms\Components\CheckboxList::make('lineSections')
                        ->hiddenLabel()
                        ->relationship('lineSections', 'id')
                        ->options($sectionOptions)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where(
                'line_id', app(InfLineAccessService::class)->getActiveLine()?->id
            )->with(['lineSections.fromElement', 'lineSections.toElement']))
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Schlüssel')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Name')->searchable(),
                Tables\Columns\TextColumn::make('homeStation.name')->label('Grundstellung'),
                Tables\Columns\TextColumn::make('line_sections_count')
                    ->label('Abschnitte')
                    ->counts('lineSections')
                    ->description(fn (InfSectionKey $record) => $record->lineSections
                        ->map(fn ($s) => ($s->fromElement?->name ?? '?').' → '.($s->toElement?->name ?? '?'))
                        ->join(', ')),
                Tables\Columns\IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->defaultSort('code')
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
            'index' => Pages\ListInfSectionKeys::route('/'),
            'create' => Pages\CreateInfSectionKey::route('/create'),
            'edit' => Pages\EditInfSectionKey::route('/{record}/edit'),
        ];
    }
}
