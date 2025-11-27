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
                Section::make('Basic Information')
                    ->schema([
                        Forms\Components\Select::make('item_type')
                            ->label('Item Type')
                            ->required()
                            ->options([
                                BillableItem::TYPE_MODULE => 'Module',
                                BillableItem::TYPE_OPERATING_UNIT => 'Operating Unit',
                                BillableItem::TYPE_FEATURE => 'Feature',
                            ])
                            ->native(false)
                            ->live(),
                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->helperText('Unique identifier (e.g., "evu", "eiu", "api_access")'),
                        Forms\Components\TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label('Description')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Pricing')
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
                            ->label('Monthly Price (€)')
                            ->required()
                            ->numeric()
                            ->prefix('€')
                            ->step(0.01)
                            ->helperText('Price per month'),
                        Forms\Components\TextInput::make('price_yearly')
                            ->label('Yearly Price (€)')
                            ->required()
                            ->numeric()
                            ->prefix('€')
                            ->step(0.01)
                            ->helperText('Full year price (according to CLAUDE.md: no discount, just monthly * 12)'),
                    ])->columns(2),

                Section::make('Module Dependencies')
                    ->schema([
                        Forms\Components\Toggle::make('is_core_feature')
                            ->label('Is Core Feature')
                            ->helperText('Is this included in a module price?')
                            ->default(false)
                            ->visible(fn ($get) => $get('item_type') === BillableItem::TYPE_FEATURE),
                        Forms\Components\Select::make('requires_module')
                            ->label('Requires Module')
                            ->options(fn () => BillableItem::modules()->pluck('name', 'code'))
                            ->required(fn ($get) => $get('item_type') === BillableItem::TYPE_OPERATING_UNIT)
                            ->nullable()
                            ->native(false)
                            ->searchable()
                            ->helperText(fn ($get) => match ($get('item_type')) {
                                BillableItem::TYPE_FEATURE => 'Which module does this feature require?',
                                BillableItem::TYPE_OPERATING_UNIT => 'REQUIRED: Which module does this operating unit belong to?',
                                default => 'Leave empty for modules'
                            })
                            ->visible(fn ($get) => in_array($get('item_type'), [BillableItem::TYPE_FEATURE, BillableItem::TYPE_OPERATING_UNIT])),
                        Forms\Components\TextInput::make('max_quantity')
                            ->label('Max Quantity')
                            ->numeric()
                            ->nullable()
                            ->helperText('Leave empty for unlimited')
                            ->visible(fn ($get) => $get('item_type') === BillableItem::TYPE_OPERATING_UNIT),
                    ])->columns(2)
                    ->visible(fn ($get) => $get('item_type') !== BillableItem::TYPE_MODULE),

                Section::make('Stripe Integration')
                    ->schema([
                        Forms\Components\TextInput::make('stripe_product_id')
                            ->label('Stripe Product ID')
                            ->disabled()
                            ->helperText('Automatically set when syncing to Stripe'),
                        Forms\Components\TextInput::make('stripe_price_id_monthly')
                            ->label('Stripe Price ID (Monthly)')
                            ->disabled()
                            ->helperText('Automatically set when syncing to Stripe'),
                        Forms\Components\TextInput::make('stripe_price_id_yearly')
                            ->label('Stripe Price ID (Yearly)')
                            ->disabled()
                            ->helperText('Automatically set when syncing to Stripe'),
                    ])->columns(3)
                    ->collapsed(),

                Section::make('Settings')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Sort Order')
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
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'module' => 'success',
                        'operating_unit' => 'info',
                        'feature' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'module' => 'Module',
                        'operating_unit' => 'Operating Unit',
                        'feature' => 'Feature',
                        default => $state,
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('requires_module')
                    ->label('Module')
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
                    ->label('Monthly')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('price_yearly')
                    ->label('Yearly')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\IconColumn::make('stripe_product_id')
                    ->label('Stripe')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->tooltip(fn ($record) => $record->stripe_product_id ? 'Synced to Stripe' : 'Not synced'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('item_type')
                    ->label('Type')
                    ->options([
                        'module' => 'Module',
                        'operating_unit' => 'Operating Unit',
                        'feature' => 'Feature',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active'),
                Tables\Filters\TernaryFilter::make('stripe_product_id')
                    ->label('Synced to Stripe')
                    ->nullable()
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('stripe_product_id'),
                        false: fn ($query) => $query->whereNull('stripe_product_id'),
                    ),
            ])
            ->actions([
                Actions\Action::make('sync_to_stripe')
                    ->label('Sync to Stripe')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Sync to Stripe')
                    ->modalDescription('This will create/update the product and prices in Stripe. Are you sure?')
                    ->action(function (BillableItem $record) {
                        try {
                            $record->syncToStripe();

                            Notification::make()
                                ->success()
                                ->title('Synced to Stripe')
                                ->body('Product and prices have been synced successfully.')
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title('Sync failed')
                                ->body('Error: '.$e->getMessage())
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
