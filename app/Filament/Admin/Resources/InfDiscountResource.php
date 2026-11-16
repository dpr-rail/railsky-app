<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfDiscountResource\Pages;
use App\Models\InfDiscount;
use App\Models\InfRailwayOperator;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfDiscountResource extends PricingResource
{
    protected static ?string $model = InfDiscount::class;

    protected static string $i18n = 'discount';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?int $navigationSort = 61;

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
                Forms\Components\TextInput::make('name')->label(static::label('name'))->required()->maxLength(255),
                Forms\Components\Select::make('subject')->label(static::label('subject'))->options(static::options('subject'))->placeholder('—'),
                Forms\Components\Select::make('kind')->label(static::label('kind'))->options(static::options('kind'))->default('discount')->required(),
                Forms\Components\Select::make('type')->label(static::label('type'))->options(static::options('type'))->default('percent')->required(),
                Forms\Components\TextInput::make('value')->label(static::label('value'))->numeric()->step(0.0001)->required(),
                Forms\Components\TextInput::make('code')->label(__('railsky.infrastructure.service_order.labels.voucher_code'))->maxLength(64)->unique(ignoreRecord: true),
                Forms\Components\Select::make('scope')->label(static::label('scope'))->options(static::options('scope'))->default('all')->required()->live(),
                Forms\Components\TagsInput::make('scope_ids')->label(static::label('scope_ids'))->visible(fn ($get) => $get('scope') !== 'all'),
                Forms\Components\Select::make('railway_operator_id')->label(static::label('operator'))
                    ->options(fn () => InfRailwayOperator::orderBy('name')->pluck('name', 'id'))->searchable()->placeholder('—'),
                Forms\Components\TextInput::make('min_order_value')->label(static::label('min_order_value'))->numeric()->prefix('€'),
                Forms\Components\TextInput::make('min_quantity')->label(static::label('min_quantity'))->numeric(),
                Forms\Components\TextInput::make('min_duration_minutes')->label(static::label('min_duration'))->numeric(),
                Forms\Components\DatePicker::make('valid_from')->label(static::label('valid_from')),
                Forms\Components\DatePicker::make('valid_to')->label(static::label('valid_to')),
                Forms\Components\Toggle::make('stackable')->label(static::label('stackable'))->default(true),
                Forms\Components\TextInput::make('priority')->label(static::label('priority'))->numeric()->default(0),
                Forms\Components\Toggle::make('is_active')->label(static::label('is_active'))->default(true),
            ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(static::label('name'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('kind')->label(static::label('kind'))->badge()
                    ->formatStateUsing(fn ($state) => __('railsky.infrastructure.pricing.options.kind.'.$state)),
                Tables\Columns\TextColumn::make('value')->label(static::label('value'))
                    ->formatStateUsing(fn ($state, InfDiscount $record) => $record->type === 'percent' ? rtrim(rtrim(number_format((float) $state, 4, ',', '.'), '0'), ',').' %' : number_format((float) $state, 2, ',', '.').' €'),
                Tables\Columns\TextColumn::make('code')->label(__('railsky.infrastructure.service_order.labels.voucher_code'))->placeholder('—')->searchable(),
                Tables\Columns\TextColumn::make('valid_from')->label(static::label('valid_from'))->date()->placeholder('—'),
                Tables\Columns\TextColumn::make('valid_to')->label(static::label('valid_to'))->date()->placeholder('—'),
                Tables\Columns\IconColumn::make('is_active')->label(static::label('is_active'))->boolean(),
            ])
            ->recordActions([Actions\EditAction::make(), Actions\ReplicateAction::make(), Actions\DeleteAction::make()])
            ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfDiscounts::route('/'),
            'create' => Pages\CreateInfDiscount::route('/create'),
            'edit' => Pages\EditInfDiscount::route('/{record}/edit'),
        ];
    }
}
