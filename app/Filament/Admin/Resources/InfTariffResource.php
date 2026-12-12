<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTariffResource\Pages;
use App\Models\InfDistancePriceBand;
use App\Models\InfElement;
use App\Models\InfElementType;
use App\Models\InfLine;
use App\Models\InfRailwayOperator;
use App\Models\InfTariff;
use App\Models\InfTariffComponent;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfTariffResource extends PricingResource
{
    protected static ?string $model = InfTariff::class;

    protected static string $i18n = 'tariff';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-currency-euro';

    protected static ?int $navigationSort = 60;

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
                Forms\Components\Select::make('subject')->label(static::label('subject'))
                    ->options(static::options('subject'))->default('service')->required()->live(),
                Forms\Components\TextInput::make('code')->label(static::label('code'))->maxLength(50),
                Forms\Components\TextInput::make('name')->label(static::label('name'))->required()->maxLength(255),
                Forms\Components\Select::make('service_kind')->label(static::label('service_kind'))
                    ->options(collect(InfElement::SERVICE_KINDS)->mapWithKeys(fn ($k) => [$k => __('railsky.infrastructure.options.service_kind.'.$k)])->all())
                    ->placeholder('—')->visible(fn ($get) => $get('subject') === 'service'),
                Forms\Components\Select::make('element_type_id')->label(static::label('element_type'))
                    ->options(fn () => InfElementType::where('is_service_facility', true)->orderBy('name_de')->pluck('name_de', 'id'))
                    ->searchable()->placeholder('—')->visible(fn ($get) => $get('subject') === 'service'),
                Forms\Components\Select::make('element_id')->label(static::label('element'))
                    ->options(fn () => InfElement::serviceFacilities()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()->placeholder('—')->visible(fn ($get) => $get('subject') === 'service'),
                Forms\Components\Select::make('line_id')->label(static::label('line'))
                    ->options(fn () => InfLine::orderBy('name')->pluck('name', 'id'))->searchable()->placeholder('—')
                    ->visible(fn ($get) => $get('subject') === 'train_path'),
                Forms\Components\TextInput::make('train_type')->label(static::label('train_type'))->maxLength(50)
                    ->visible(fn ($get) => $get('subject') === 'train_path'),
                Forms\Components\Select::make('railway_operator_id')->label(static::label('operator'))
                    ->options(fn () => InfRailwayOperator::orderBy('name')->pluck('name', 'id'))->searchable()->placeholder('—'),
                Forms\Components\DatePicker::make('valid_from')->label(static::label('valid_from'))->required()->default(now()),
                Forms\Components\DatePicker::make('valid_to')->label(static::label('valid_to')),
                Forms\Components\TextInput::make('currency')->label(static::label('currency'))->default('EUR')->maxLength(3)->required(),
                Forms\Components\TextInput::make('tax_rate')->label(static::label('tax_rate'))->numeric()->default(19)->required(),
                Forms\Components\TextInput::make('priority')->label(static::label('priority'))->numeric()->default(0),
                Forms\Components\Toggle::make('is_active')->label(static::label('is_active'))->default(true),
                Forms\Components\Textarea::make('notes')->label(static::label('notes'))->columnSpanFull(),
            ])->columns(2),

            Section::make(static::label('components'))->schema([
                Forms\Components\Repeater::make('components')->relationship()->hiddenLabel()
                    ->orderColumn('sort_order')->collapsible()->cloneable()
                    ->itemLabel(fn (array $state) => ($state['name'] ?? '').($state['basis'] ?? null ? ' · '.__('railsky.infrastructure.pricing.options.basis.'.$state['basis']) : ''))
                    ->schema([
                        Forms\Components\TextInput::make('name')->label(static::label('name'))->required()->maxLength(255),
                        Forms\Components\Select::make('basis')->label(static::label('basis'))
                            ->options(static::optionList('basis', InfTariffComponent::BASES))->required()->live(),
                        Forms\Components\TextInput::make('unit_price')->label(static::label('unit_price'))->numeric()->step(0.0001)->default(0)->required()->prefix('€'),
                        Forms\Components\Select::make('time_unit')->label(static::label('time_unit'))
                            ->options(static::optionList('time_unit', InfTariffComponent::TIME_UNITS))
                            ->visible(fn ($get) => $get('basis') === 'per_time_unit')->required(fn ($get) => $get('basis') === 'per_time_unit'),
                        Forms\Components\Select::make('time_rounding')->label(static::label('time_rounding'))
                            ->options(static::optionList('time_rounding', ['none', 'ceil', 'floor', 'round']))->default('none')
                            ->visible(fn ($get) => $get('basis') === 'per_time_unit'),
                        Forms\Components\TextInput::make('free_units')->label(static::label('free_units'))->numeric()->step(0.0001),
                        Forms\Components\TextInput::make('min_charge')->label(static::label('min_charge'))->numeric()->prefix('€'),
                        Forms\Components\TextInput::make('max_charge')->label(static::label('max_charge'))->numeric()->prefix('€'),
                        Forms\Components\Select::make('distance_price_band_id')->label(static::label('distance_band_ref'))
                            ->helperText(__('railsky.infrastructure.pricing.labels.distance_band_help'))
                            ->options(fn () => InfDistancePriceBand::orderBy('from_km')->get()->mapWithKeys(fn ($b) => [$b->id => ($b->name ?: '#'.$b->id).' ('.$b->from_km.'–'.($b->to_km ?? '∞').' km)'])->all())
                            ->placeholder('—')->columnSpanFull()
                            ->visible(fn ($get) => in_array($get('basis'), ['per_km', 'per_train_km'], true)),
                        Forms\Components\Repeater::make('tiers')->label(static::label('tiers'))->columnSpanFull()->defaultItems(0)
                            ->schema([
                                Forms\Components\TextInput::make('from')->label(static::label('tier_from'))->numeric()->required(),
                                Forms\Components\TextInput::make('to')->label(static::label('tier_to'))->numeric(),
                                Forms\Components\TextInput::make('unit_price')->label(static::label('tier_price'))->numeric()->step(0.0001)->required()->prefix('€'),
                            ])->columns(3),
                        Fieldset::make(static::label('window'))->columnSpanFull()->columns(3)->schema([
                            Forms\Components\TextInput::make('conditions.window.from')->label(static::label('window_from'))->placeholder('22:00')->regex('/^([01]\d|2[0-3]):[0-5]\d$/'),
                            Forms\Components\TextInput::make('conditions.window.to')->label(static::label('window_to'))->placeholder('06:00')->regex('/^([01]\d|2[0-3]):[0-5]\d$/'),
                            Forms\Components\CheckboxList::make('conditions.window.days')->label(static::label('window_days'))
                                ->options(collect(range(1, 7))->mapWithKeys(fn ($d) => [$d => __('railsky.infrastructure.pricing.options.weekday.'.$d)])->all())->columns(7),
                        ]),
                        Forms\Components\TagsInput::make('conditions.train_types')->label(static::label('train_types')),
                        Forms\Components\TextInput::make('conditions.min_quantity')->label(static::label('min_quantity'))->numeric(),
                        Forms\Components\TextInput::make('conditions.max_quantity')->label(static::label('max_quantity'))->numeric(),
                    ])->columns(4),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(static::label('name'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('subject')->label(static::label('subject'))->badge()
                    ->formatStateUsing(fn ($state) => __('railsky.infrastructure.pricing.options.subject.'.$state)),
                Tables\Columns\TextColumn::make('service_kind')->label(static::label('service_kind'))
                    ->formatStateUsing(fn ($state) => $state ? __('railsky.infrastructure.options.service_kind.'.$state) : '—'),
                Tables\Columns\TextColumn::make('components_count')->counts('components')->label(static::label('components')),
                Tables\Columns\TextColumn::make('valid_from')->label(static::label('valid_from'))->date()->sortable(),
                Tables\Columns\TextColumn::make('valid_to')->label(static::label('valid_to'))->date()->placeholder('—'),
                Tables\Columns\IconColumn::make('is_active')->label(static::label('is_active'))->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('subject')->label(static::label('subject'))->options(static::options('subject')),
                Tables\Filters\TernaryFilter::make('is_active')->label(static::label('is_active')),
            ])
            ->defaultSort('valid_from', 'desc')
            ->recordActions([Actions\EditAction::make(), Actions\ReplicateAction::make(), Actions\DeleteAction::make()])
            ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfTariffs::route('/'),
            'create' => Pages\CreateInfTariff::route('/create'),
            'edit' => Pages\EditInfTariff::route('/{record}/edit'),
        ];
    }
}
