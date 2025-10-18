<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\PriceChangeResource\Pages;
use App\Models\PriceChange;
use App\Models\BillableItem;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;

class PriceChangeResource extends Resource
{
    protected static ?string $model = PriceChange::class;

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-arrow-trending-up';
    }

    protected static ?string $navigationLabel = 'Price Changes';

    public static function getNavigationGroup(): ?string
    {
        return 'Billing';
    }

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Price Change Details')
                    ->schema([
                        Forms\Components\Select::make('billable_item_code')
                            ->label('Billable Item')
                            ->required()
                            ->searchable()
                            ->options(BillableItem::all()->mapWithKeys(function ($item) {
                                return [
                                    $item->code => sprintf(
                                        '%s (€%s/mo, €%s/yr)',
                                        $item->name,
                                        number_format($item->price_monthly, 2),
                                        number_format($item->price_yearly, 2)
                                    )
                                ];
                            }))
                            ->live()
                            ->afterStateUpdated(function ($state, $set, $get) {
                                if ($state) {
                                    $item = BillableItem::where('code', $state)->first();
                                    $changeType = $get('change_type');
                                    $changeValue = $get('change_value');
                                    if ($item && $changeType && $changeValue !== null && $changeValue !== '') {
                                        self::calculatePrices($item, $changeType, (float) $changeValue, $set);
                                    }
                                }
                            }),

                        Forms\Components\DatePicker::make('effective_date')
                            ->label('Effective Date')
                            ->required()
                            ->minDate(now())
                            ->helperText('The date when this price change becomes effective'),

                        Forms\Components\Select::make('change_type')
                            ->label('Change Type')
                            ->required()
                            ->options([
                                PriceChange::CHANGE_TYPE_PERCENTAGE => 'Percentage Increase',
                                PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'Fixed Amount Increase',
                                PriceChange::CHANGE_TYPE_FIXED_VALUE => 'Set to Fixed Value',
                            ])
                            ->live()
                            ->afterStateUpdated(function ($state, $get, $set) {
                                $itemCode = $get('billable_item_code');
                                $value = $get('change_value');
                                if ($itemCode && $state && $value !== null && $value !== '') {
                                    $item = BillableItem::where('code', $itemCode)->first();
                                    if ($item) {
                                        self::calculatePrices($item, $state, (float) $value, $set);
                                    }
                                }
                            }),

                        Forms\Components\TextInput::make('change_value')
                            ->label('Change Value')
                            ->required()
                            ->numeric()
                            ->step(0.01)
                            ->reactive()
                            ->afterStateUpdated(function ($state, $get, $set) {
                                $itemCode = $get('billable_item_code');
                                $changeType = $get('change_type');
                                if ($itemCode && $changeType && $state !== null && $state !== '') {
                                    $item = BillableItem::where('code', $itemCode)->first();
                                    if ($item) {
                                        self::calculatePrices($item, $changeType, (float) $state, $set);
                                    }
                                }
                            })
                            ->live(debounce: 500)
                            ->helperText(fn ($get) => match ($get('change_type')) {
                                PriceChange::CHANGE_TYPE_PERCENTAGE => 'Enter percentage (e.g., 5 for 5% increase)',
                                PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'Enter amount to add (e.g., 10 for +€10)',
                                PriceChange::CHANGE_TYPE_FIXED_VALUE => 'Enter new monthly price (yearly is 12x)',
                                default => '',
                            }),

                        Forms\Components\TextInput::make('new_price_monthly')
                            ->label('New Monthly Price')
                            ->required()
                            ->numeric()
                            ->prefix('€')
                            ->disabled()
                            ->dehydrated(),

                        Forms\Components\TextInput::make('new_price_yearly')
                            ->label('New Yearly Price')
                            ->required()
                            ->numeric()
                            ->prefix('€')
                            ->disabled()
                            ->dehydrated(),

                        Forms\Components\Textarea::make('reason')
                            ->label('Reason / Notes')
                            ->rows(3)
                            ->helperText('Explain why this price change is being made'),

                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->required()
                            ->options([
                                PriceChange::STATUS_SCHEDULED => 'Scheduled',
                                PriceChange::STATUS_ACTIVE => 'Active',
                                PriceChange::STATUS_SUPERSEDED => 'Superseded',
                            ])
                            ->default(PriceChange::STATUS_SCHEDULED)
                            ->disabled(fn ($record) => $record !== null), // Disable editing status for existing records
                    ])
                    ->columns(2),
            ]);
    }

    protected static function calculatePrices(BillableItem $item, string $changeType, float $changeValue, $set): void
    {
        $currentMonthly = $item->price_monthly;
        $currentYearly = $item->price_yearly;

        switch ($changeType) {
            case PriceChange::CHANGE_TYPE_PERCENTAGE:
                $multiplier = 1 + ($changeValue / 100);
                $newMonthly = round($currentMonthly * $multiplier, 2);
                $newYearly = round($currentYearly * $multiplier, 2);
                break;

            case PriceChange::CHANGE_TYPE_FIXED_INCREASE:
                $newMonthly = $currentMonthly + $changeValue;
                $newYearly = $currentYearly + ($changeValue * 12);
                break;

            case PriceChange::CHANGE_TYPE_FIXED_VALUE:
                $newMonthly = $changeValue;
                $newYearly = $changeValue * 12;
                break;

            default:
                return;
        }

        $set('new_price_monthly', $newMonthly);
        $set('new_price_yearly', $newYearly);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('billableItem.name')
                    ->label('Item')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('effective_date')
                    ->label('Effective Date')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('change_type')
                    ->label('Change Type')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        PriceChange::CHANGE_TYPE_PERCENTAGE => 'Percentage',
                        PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'Fixed Increase',
                        PriceChange::CHANGE_TYPE_FIXED_VALUE => 'Fixed Value',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        PriceChange::CHANGE_TYPE_PERCENTAGE => 'warning',
                        PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'info',
                        PriceChange::CHANGE_TYPE_FIXED_VALUE => 'primary',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('change_value')
                    ->label('Change Value')
                    ->formatStateUsing(fn (string $state, $record): string => match ($record->change_type) {
                        PriceChange::CHANGE_TYPE_PERCENTAGE => $state . '%',
                        PriceChange::CHANGE_TYPE_FIXED_INCREASE => '+€' . number_format($state, 2),
                        PriceChange::CHANGE_TYPE_FIXED_VALUE => '€' . number_format($state, 2),
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('new_price_monthly')
                    ->label('New Monthly')
                    ->money('EUR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('new_price_yearly')
                    ->label('New Yearly')
                    ->money('EUR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => PriceChange::STATUS_SCHEDULED,
                        'success' => PriceChange::STATUS_ACTIVE,
                        'gray' => PriceChange::STATUS_SUPERSEDED,
                    ]),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        PriceChange::STATUS_SCHEDULED => 'Scheduled',
                        PriceChange::STATUS_ACTIVE => 'Active',
                        PriceChange::STATUS_SUPERSEDED => 'Superseded',
                    ]),

                Tables\Filters\SelectFilter::make('change_type')
                    ->options([
                        PriceChange::CHANGE_TYPE_PERCENTAGE => 'Percentage',
                        PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'Fixed Increase',
                        PriceChange::CHANGE_TYPE_FIXED_VALUE => 'Fixed Value',
                    ]),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make()
                    ->hidden(fn ($record) => $record->status === PriceChange::STATUS_ACTIVE),
                Actions\DeleteAction::make()
                    ->hidden(fn ($record) => $record->status === PriceChange::STATUS_ACTIVE),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('effective_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPriceChanges::route('/'),
            'create' => Pages\CreatePriceChange::route('/create'),
            'view' => Pages\ViewPriceChange::route('/{record}'),
            'edit' => Pages\EditPriceChange::route('/{record}/edit'),
        ];
    }
}
