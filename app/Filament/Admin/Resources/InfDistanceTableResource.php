<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfDistanceTableResource\Pages;
use App\Models\InfDistanceTable;
use App\Models\InfElement;
use App\Models\InfLine;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfDistanceTableResource extends PricingResource
{
    protected static ?string $model = InfDistanceTable::class;

    protected static string $i18n = 'distance_table';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-table-cells';

    protected static ?int $navigationSort = 63;

    public static function getLabel(): string
    {
        return parent::getLabel();
    }

    public static function getPluralLabel(): string
    {
        return parent::getPluralLabel();
    }

    public static function form(Schema $schema): Schema
    {
        $points = fn () => InfElement::whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))->orderBy('name')->pluck('name', 'id');

        return $schema->schema([
            Section::make(static::getLabel())->schema([
                Forms\Components\TextInput::make('name')->label(static::label('name'))->required()->maxLength(255),
                Forms\Components\Select::make('line_id')->label(static::label('line'))->options(fn () => InfLine::orderBy('name')->pluck('name', 'id'))->searchable()->placeholder('—'),
                Forms\Components\DatePicker::make('valid_from')->label(static::label('valid_from'))->required()->default(now()),
                Forms\Components\DatePicker::make('valid_to')->label(static::label('valid_to')),
                Forms\Components\Toggle::make('is_active')->label(static::label('is_active'))->default(true),
            ])->columns(3),
            Section::make(static::label('rows'))->schema([
                Forms\Components\Repeater::make('rows')->relationship()->hiddenLabel()->defaultItems(0)->collapsible()->collapsed()
                    ->itemLabel(fn (array $state) => ($state['distance_km'] ?? '').' km')
                    ->schema([
                        Forms\Components\Select::make('from_element_id')->label(static::label('from_element'))->options($points)->searchable()->required(),
                        Forms\Components\Select::make('to_element_id')->label(static::label('to_element'))->options($points)->searchable()->required(),
                        Forms\Components\TextInput::make('distance_km')->label(static::label('distance_km'))->numeric()->step(0.001)->required(),
                    ])->columns(3),
            ])->visibleOn('edit'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(static::label('name'))->searchable(),
                Tables\Columns\TextColumn::make('line.name')->label(static::label('line'))->placeholder('—'),
                Tables\Columns\TextColumn::make('rows_count')->counts('rows')->label(static::label('rows')),
                Tables\Columns\TextColumn::make('valid_from')->label(static::label('valid_from'))->date(),
                Tables\Columns\IconColumn::make('is_active')->label(static::label('is_active'))->boolean(),
            ])
            ->recordActions([Actions\EditAction::make(), Actions\DeleteAction::make()])
            ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfDistanceTables::route('/'),
            'create' => Pages\CreateInfDistanceTable::route('/create'),
            'edit' => Pages\EditInfDistanceTable::route('/{record}/edit'),
        ];
    }
}
