<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfDistancePriceBandResource\Pages;
use App\Models\InfDistancePriceBand;
use App\Models\InfLine;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfDistancePriceBandResource extends PricingResource
{
    protected static ?string $model = InfDistancePriceBand::class;

    protected static string $i18n = 'distance_band';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?int $navigationSort = 64;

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
        return $schema->schema([
            Section::make(static::getLabel())->schema([
                Forms\Components\TextInput::make('name')->label(static::label('name'))->maxLength(255),
                Forms\Components\Select::make('line_id')->label(static::label('line'))->options(fn () => InfLine::orderBy('name')->pluck('name', 'id'))->searchable()->placeholder('—'),
                Forms\Components\TextInput::make('train_type')->label(static::label('train_type'))->maxLength(50),
                Forms\Components\TextInput::make('from_km')->label(static::label('from_km'))->numeric()->step(0.001)->required()->default(0),
                Forms\Components\TextInput::make('to_km')->label(static::label('to_km'))->numeric()->step(0.001)->gt('from_km'),
                Forms\Components\TextInput::make('price_per_km')->label(static::label('price_per_km'))->numeric()->step(0.0001)->prefix('€')->requiredWithout('fixed_price'),
                Forms\Components\TextInput::make('fixed_price')->label(static::label('fixed_price'))->numeric()->prefix('€')->requiredWithout('price_per_km'),
                Forms\Components\DatePicker::make('valid_from')->label(static::label('valid_from'))->required()->default(now()),
                Forms\Components\DatePicker::make('valid_to')->label(static::label('valid_to')),
                Forms\Components\Toggle::make('is_active')->label(static::label('is_active'))->default(true),
            ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(static::label('name'))->placeholder('—'),
                Tables\Columns\TextColumn::make('from_km')->label(static::label('from_km'))->sortable(),
                Tables\Columns\TextColumn::make('to_km')->label(static::label('to_km'))->placeholder('∞'),
                Tables\Columns\TextColumn::make('price_per_km')->label(static::label('price_per_km'))->money('EUR', 4)->placeholder('—'),
                Tables\Columns\TextColumn::make('fixed_price')->label(static::label('fixed_price'))->money('EUR')->placeholder('—'),
                Tables\Columns\TextColumn::make('valid_from')->label(static::label('valid_from'))->date(),
                Tables\Columns\IconColumn::make('is_active')->label(static::label('is_active'))->boolean(),
            ])
            ->defaultSort('from_km')
            ->recordActions([Actions\EditAction::make(), Actions\DeleteAction::make()])
            ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfDistancePriceBands::route('/'),
            'create' => Pages\CreateInfDistancePriceBand::route('/create'),
            'edit' => Pages\EditInfDistancePriceBand::route('/{record}/edit'),
        ];
    }
}
