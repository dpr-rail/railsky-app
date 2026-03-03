<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\BillableItemResource\Pages;
use App\Filament\SuperAdmin\Resources\BillableItemResource\RelationManagers;
use App\Models\BillableItem;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class BillableItemResource extends Resource
{
    protected static ?string $model = BillableItem::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.billable_item.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.billable_item.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.billable_item.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.billing_subscriptions');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.basic_information'))
                    ->schema([
                        Forms\Components\Select::make('item_type')
                            ->label(__('railsky.labels.item_type'))
                            ->required()
                            ->options([
                                BillableItem::TYPE_MODULE => __('railsky.options.item_type.module'),
                                BillableItem::TYPE_OPERATING_UNIT => __('railsky.options.item_type.operating_unit'),
                                BillableItem::TYPE_FEATURE => __('railsky.options.item_type.feature'),
                            ])
                            ->native(false)
                            ->live(),
                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->helperText(__('railsky.help.billable_item_code')),
                        Forms\Components\TextInput::make('name')
                            ->label(__('railsky.fields.name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.fields.description'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make(__('railsky.sections.pricing'))
                    ->schema([
                        Forms\Components\Placeholder::make('price_info')
                            ->label('')
                            ->content(function ($record) {
                                if (! $record) {
                                    return '';
                                }

                                $nextChange = \App\Models\PriceChange::getNextScheduledPriceChange($record->code);
                                $activeChange = \App\Models\PriceChange::getActivePriceChange($record->code);

                                if ($nextChange) {
                                    return view('filament.components.price-info-banner', [
                                        'type' => 'scheduled',
                                        'priceChange' => $nextChange,
                                    ]);
                                }

                                if ($activeChange) {
                                    return view('filament.components.price-info-banner', [
                                        'type' => 'active',
                                        'priceChange' => $activeChange,
                                    ]);
                                }

                                return '';
                            })
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('price_monthly')
                            ->label(__('railsky.labels.price_monthly'))
                            ->required()
                            ->numeric()
                            ->prefix('€')
                            ->step(0.01)
                            ->helperText(__('railsky.help.price_per_month')),
                        Forms\Components\TextInput::make('price_yearly')
                            ->label(__('railsky.labels.price_yearly'))
                            ->required()
                            ->numeric()
                            ->prefix('€')
                            ->step(0.01)
                            ->helperText(__('railsky.help.price_yearly')),
                    ])->columns(2),

                Section::make(__('railsky.sections.module_dependencies'))
                    ->schema([
                        Forms\Components\Toggle::make('is_core_feature')
                            ->label(__('railsky.labels.is_core_feature'))
                            ->helperText(__('railsky.help.is_core_feature'))
                            ->default(false)
                            ->visible(fn ($get) => $get('item_type') === BillableItem::TYPE_FEATURE),
                        Forms\Components\Select::make('requires_module')
                            ->label(__('railsky.labels.requires_module'))
                            ->options(fn () => BillableItem::modules()->pluck('name', 'code'))
                            ->required(fn ($get) => $get('item_type') === BillableItem::TYPE_OPERATING_UNIT)
                            ->nullable()
                            ->native(false)
                            ->searchable()
                            ->helperText(fn ($get) => match ($get('item_type')) {
                                BillableItem::TYPE_FEATURE => __('railsky.help.requires_module_feature'),
                                BillableItem::TYPE_OPERATING_UNIT => __('railsky.help.requires_module_unit'),
                                default => __('railsky.help.requires_module_empty')
                            })
                            ->visible(fn ($get) => in_array($get('item_type'), [BillableItem::TYPE_FEATURE, BillableItem::TYPE_OPERATING_UNIT])),
                        Forms\Components\TextInput::make('max_quantity')
                            ->label(__('railsky.labels.max_quantity'))
                            ->numeric()
                            ->nullable()
                            ->helperText(__('railsky.help.max_quantity'))
                            ->visible(fn ($get) => $get('item_type') === BillableItem::TYPE_OPERATING_UNIT),
                    ])->columns(2)
                    ->visible(fn ($get) => $get('item_type') !== BillableItem::TYPE_MODULE),

                Section::make(__('railsky.sections.stripe_integration'))
                    ->schema([
                        Forms\Components\TextInput::make('stripe_product_id')
                            ->label(__('railsky.labels.stripe_product_id'))
                            ->disabled()
                            ->helperText(__('railsky.help.stripe_auto_set')),
                        Forms\Components\TextInput::make('stripe_price_id_monthly')
                            ->label(__('railsky.labels.stripe_price_id_monthly'))
                            ->disabled()
                            ->helperText(__('railsky.help.stripe_auto_set')),
                        Forms\Components\TextInput::make('stripe_price_id_yearly')
                            ->label(__('railsky.labels.stripe_price_id_yearly'))
                            ->disabled()
                            ->helperText(__('railsky.help.stripe_auto_set')),
                    ])->columns(3)
                    ->collapsed(),

                Section::make(__('railsky.sections.settings'))
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label(__('railsky.labels.active'))
                            ->default(true),
                        Forms\Components\TextInput::make('sort_order')
                            ->label(__('railsky.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('item_type')
                    ->label(__('railsky.labels.type'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'module' => 'success',
                        'operating_unit' => 'info',
                        'feature' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'module' => __('railsky.options.item_type.module'),
                        'operating_unit' => __('railsky.options.item_type.operating_unit'),
                        'feature' => __('railsky.options.item_type.feature'),
                        default => $state,
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.fields.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('requires_module')
                    ->label(__('railsky.labels.module'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(function ($state) {
                        if (! $state) {
                            return '-';
                        }
                        $module = BillableItem::where('code', $state)->first();

                        return $module ? $module->name : $state;
                    })
                    ->visible(fn () => true),
                Tables\Columns\TextColumn::make('price_monthly')
                    ->label(__('railsky.labels.monthly'))
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('price_yearly')
                    ->label(__('railsky.labels.yearly'))
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\IconColumn::make('stripe_product_id')
                    ->label('Stripe')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->tooltip(fn ($record) => $record->stripe_product_id ? __('railsky.messages.synced_to_stripe') : __('railsky.messages.not_synced')),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.labels.active'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label(__('railsky.labels.order'))
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('item_type')
                    ->label(__('railsky.labels.type'))
                    ->options([
                        'module' => __('railsky.options.item_type.module'),
                        'operating_unit' => __('railsky.options.item_type.operating_unit'),
                        'feature' => __('railsky.options.item_type.feature'),
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('railsky.labels.active')),
                Tables\Filters\TernaryFilter::make('stripe_product_id')
                    ->label(__('railsky.labels.synced_to_stripe'))
                    ->nullable()
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('stripe_product_id'),
                        false: fn ($query) => $query->whereNull('stripe_product_id'),
                    ),
            ])
            ->actions([
                Actions\Action::make('sync_to_stripe')
                    ->label(__('railsky.actions.sync_to_stripe'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading(__('railsky.modals.sync_to_stripe'))
                    ->modalDescription(__('railsky.modals.sync_to_stripe_description'))
                    ->action(function (BillableItem $record) {
                        try {
                            $record->syncToStripe();

                            Notification::make()
                                ->success()
                                ->title(__('railsky.messages.synced_to_stripe'))
                                ->body(__('railsky.messages.product_prices_synced'))
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title(__('railsky.messages.sync_failed'))
                                ->body(__('railsky.messages.error').': '.$e->getMessage())
                                ->send();
                        }
                    }),
                Actions\ViewAction::make()
                    ->iconButton(),
                Actions\EditAction::make()
                    ->iconButton(),
                Actions\DeleteAction::make()
                    ->iconButton(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PriceChangesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBillableItems::route('/'),
            'create' => Pages\CreateBillableItem::route('/create'),
            'view' => Pages\ViewBillableItem::route('/{record}'),
            'edit' => Pages\EditBillableItem::route('/{record}/edit'),
        ];
    }
}
