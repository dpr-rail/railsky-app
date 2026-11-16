<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfChangeFeeRuleResource\Pages;
use App\Models\InfChangeFeeRule;
use App\Models\InfElement;
use App\Models\InfElementType;
use App\Models\InfRailwayOperator;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfChangeFeeRuleResource extends PricingResource
{
    protected static ?string $model = InfChangeFeeRule::class;

    protected static string $i18n = 'change_fee_rule';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-left';

    protected static ?int $navigationSort = 62;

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
                Forms\Components\Select::make('subject')->label(static::label('subject'))->options(static::options('subject'))->default('service')->required(),
                Forms\Components\Select::make('action')->label(static::label('action'))
                    ->options(static::optionList('action', InfChangeFeeRule::ACTIONS))->default('cancel')->required(),
                Forms\Components\TextInput::make('lead_time_from_hours')->label(static::label('lead_from'))->numeric()->minValue(0),
                Forms\Components\TextInput::make('lead_time_to_hours')->label(static::label('lead_to'))->numeric()->minValue(0),
                Forms\Components\Select::make('fee_type')->label(static::label('fee_type'))
                    ->options(static::optionList('fee_type', InfChangeFeeRule::FEE_TYPES))->default('percent_of_order')->required(),
                Forms\Components\TextInput::make('value')->label(static::label('value'))->numeric()->step(0.0001)->default(0)->required(),
                Forms\Components\TextInput::make('min_fee')->label(static::label('min_fee'))->numeric()->prefix('€'),
                Forms\Components\TextInput::make('max_fee')->label(static::label('max_fee'))->numeric()->prefix('€'),
                Forms\Components\TextInput::make('free_changes')->label(static::label('free_changes'))->numeric()->default(0),
                Forms\Components\Select::make('refund_policy')->label(static::label('refund_policy'))->options(static::options('refund'))->default('none'),
                Forms\Components\CheckboxList::make('conditions.exempt_causes')->label(static::label('exempt_causes'))
                    ->options(static::optionList('cause', ['infrastructure_manager', 'force_majeure']))
                    ->default(['infrastructure_manager', 'force_majeure']),
            ])->columns(3),
            Section::make(static::label('scope'))->schema([
                Forms\Components\Select::make('service_kind')->label(static::label('service_kind'))
                    ->options(collect(InfElement::SERVICE_KINDS)->mapWithKeys(fn ($k) => [$k => __('railsky.infrastructure.options.service_kind.'.$k)])->all())->placeholder('—'),
                Forms\Components\Select::make('element_type_id')->label(static::label('element_type'))
                    ->options(fn () => InfElementType::where('is_service_facility', true)->orderBy('name_de')->pluck('name_de', 'id'))->searchable()->placeholder('—'),
                Forms\Components\Select::make('element_id')->label(static::label('element'))
                    ->options(fn () => InfElement::serviceFacilities()->orderBy('name')->pluck('name', 'id'))->searchable()->placeholder('—'),
                Forms\Components\TextInput::make('train_type')->label(static::label('train_type'))->maxLength(50),
                Forms\Components\Select::make('railway_operator_id')->label(static::label('operator'))
                    ->options(fn () => InfRailwayOperator::orderBy('name')->pluck('name', 'id'))->searchable()->placeholder('—'),
                Forms\Components\DatePicker::make('valid_from')->label(static::label('valid_from')),
                Forms\Components\DatePicker::make('valid_to')->label(static::label('valid_to')),
                Forms\Components\TextInput::make('priority')->label(static::label('priority'))->numeric()->default(0),
                Forms\Components\Toggle::make('is_active')->label(static::label('is_active'))->default(true),
            ])->columns(3)->collapsible(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(static::label('name'))->searchable(),
                Tables\Columns\TextColumn::make('action')->label(static::label('action'))->badge()
                    ->formatStateUsing(fn ($state) => __('railsky.infrastructure.pricing.options.action.'.$state)),
                Tables\Columns\TextColumn::make('lead_time_from_hours')->label(static::label('lead_from'))->placeholder('—')->sortable(),
                Tables\Columns\TextColumn::make('lead_time_to_hours')->label(static::label('lead_to'))->placeholder('—'),
                Tables\Columns\TextColumn::make('fee_type')->label(static::label('fee_type'))
                    ->formatStateUsing(fn ($state) => __('railsky.infrastructure.pricing.options.fee_type.'.$state)),
                Tables\Columns\TextColumn::make('value')->label(static::label('value')),
                Tables\Columns\IconColumn::make('is_active')->label(static::label('is_active'))->boolean(),
            ])
            ->defaultSort('action')
            ->recordActions([Actions\EditAction::make(), Actions\ReplicateAction::make(), Actions\DeleteAction::make()])
            ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfChangeFeeRules::route('/'),
            'create' => Pages\CreateInfChangeFeeRule::route('/create'),
            'edit' => Pages\EditInfChangeFeeRule::route('/{record}/edit'),
        ];
    }
}
