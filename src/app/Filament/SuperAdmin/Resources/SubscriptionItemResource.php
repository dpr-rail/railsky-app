<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\SubscriptionItemResource\Pages;
use App\Models\BillableItem;
use App\Models\SubscriptionItem;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class SubscriptionItemResource extends Resource
{
    protected static ?string $model = SubscriptionItem::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    public static function getNavigationLabel(): string
    {
        return 'Subscription Items';
    }

    public static function getLabel(): string
    {
        return 'Subscription Item';
    }

    public static function getPluralLabel(): string
    {
        return 'Subscription Items';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.billing_subscriptions');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Subscription Details')
                    ->schema([
                        Forms\Components\Select::make('tenant_id')
                            ->label('Tenant')
                            ->relationship('tenant', 'name')
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('item_code')
                            ->label('Item')
                            ->options(BillableItem::pluck('name', 'code'))
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('item_type')
                            ->label('Item Type')
                            ->options([
                                'module' => 'Module',
                                'feature' => 'Feature',
                                'operating_unit' => 'Operating Unit',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('item_name')
                            ->label('Item Name')
                            ->required()
                            ->maxLength(255),
                    ])->columns(2),

                Section::make('Pricing & Billing')
                    ->schema([
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantity')
                            ->numeric()
                            ->default(1)
                            ->required(),
                        Forms\Components\TextInput::make('unit_price')
                            ->label('Unit Price')
                            ->numeric()
                            ->prefix('€')
                            ->required(),
                        Forms\Components\Select::make('billing_period')
                            ->label('Billing Period')
                            ->options([
                                'monthly' => 'Monthly',
                                'yearly' => 'Yearly',
                            ])
                            ->default('yearly')
                            ->required(),
                        Forms\Components\TextInput::make('total_price')
                            ->label('Total Price')
                            ->numeric()
                            ->prefix('€')
                            ->required(),
                    ])->columns(2),

                Section::make('Subscription Period')
                    ->schema([
                        Forms\Components\DateTimePicker::make('subscription_start')
                            ->label('Start Date')
                            ->required(),
                        Forms\Components\DateTimePicker::make('subscription_end')
                            ->label('End Date')
                            ->required(),
                        Forms\Components\Toggle::make('is_trial')
                            ->label('Is Trial')
                            ->default(false),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                SubscriptionItem::STATUS_ACTIVE => 'Active',
                                SubscriptionItem::STATUS_INACTIVE => 'Inactive',
                                SubscriptionItem::STATUS_CANCELLED => 'Cancelled',
                                SubscriptionItem::STATUS_EXPIRED => 'Expired',
                                SubscriptionItem::STATUS_READ_ONLY => 'Read-Only',
                                SubscriptionItem::STATUS_DEACTIVATED => 'Deactivated',
                            ])
                            ->required()
                            ->default(SubscriptionItem::STATUS_ACTIVE),
                    ])->columns(2),

                Section::make('Cancellation Details')
                    ->schema([
                        Forms\Components\DateTimePicker::make('cancellation_requested_at')
                            ->label('Cancellation Requested At')
                            ->disabled(),
                        Forms\Components\DatePicker::make('cancellation_date')
                            ->label('Cancellation Date')
                            ->disabled(),
                        Forms\Components\Textarea::make('cancellation_reason')
                            ->label('Cancellation Reason')
                            ->disabled()
                            ->rows(2),
                    ])->columns(2)
                    ->collapsible()
                    ->collapsed(),

                Section::make('Stripe Integration')
                    ->schema([
                        Forms\Components\TextInput::make('stripe_subscription_id')
                            ->label('Stripe Subscription ID')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('stripe_price_id')
                            ->label('Stripe Price ID')
                            ->maxLength(255),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tenant.name')
                    ->label('Tenant')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('item_name')
                    ->label('Item')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('item_type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'module' => 'primary',
                        'feature' => 'info',
                        'operating_unit' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('billing_period')
                    ->label('Period')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'monthly' ? 'Monthly' : 'Yearly')
                    ->color(fn (string $state): string => $state === 'yearly' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Qty')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_price')
                    ->label('Price')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        SubscriptionItem::STATUS_ACTIVE => 'success',
                        SubscriptionItem::STATUS_INACTIVE => 'gray',
                        SubscriptionItem::STATUS_CANCELLED => 'danger',
                        SubscriptionItem::STATUS_EXPIRED => 'warning',
                        SubscriptionItem::STATUS_READ_ONLY => 'info',
                        SubscriptionItem::STATUS_DEACTIVATED => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\IconColumn::make('is_trial')
                    ->label('Trial')
                    ->boolean(),
                Tables\Columns\TextColumn::make('subscription_end')
                    ->label('Expires')
                    ->date('d.m.Y')
                    ->sortable()
                    ->since(),
                Tables\Columns\IconColumn::make('isCancellationPending')
                    ->label('Cancelled')
                    ->boolean()
                    ->getStateUsing(fn (SubscriptionItem $record) => $record->isCancellationPending())
                    ->tooltip(fn (SubscriptionItem $record) => $record->isCancellationPending()
                        ? 'Gekündigt am: '.$record->cancellation_requested_at->format('d.m.Y H:i')
                        : 'Nicht gekündigt'),
                Tables\Columns\TextColumn::make('cancellation_date')
                    ->label('Endet am')
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('cancellation_reason')
                    ->label('Kündigungsgrund')
                    ->limit(30)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        SubscriptionItem::STATUS_ACTIVE => 'Active',
                        SubscriptionItem::STATUS_INACTIVE => 'Inactive',
                        SubscriptionItem::STATUS_CANCELLED => 'Cancelled',
                        SubscriptionItem::STATUS_EXPIRED => 'Expired',
                        SubscriptionItem::STATUS_READ_ONLY => 'Read-Only',
                        SubscriptionItem::STATUS_DEACTIVATED => 'Deactivated',
                    ]),
                Tables\Filters\SelectFilter::make('item_type')
                    ->options([
                        'module' => 'Modules',
                        'feature' => 'Features',
                        'operating_unit' => 'Operating Units',
                    ]),
                Tables\Filters\SelectFilter::make('billing_period')
                    ->options([
                        'monthly' => 'Monthly',
                        'yearly' => 'Yearly',
                    ]),
                Tables\Filters\TernaryFilter::make('is_trial')
                    ->label('Trial Subscriptions'),
                Tables\Filters\Filter::make('expiring_soon')
                    ->label('Expiring in 30 days')
                    ->query(fn ($query) => $query->whereBetween('subscription_end', [now(), now()->addDays(30)])),
            ])
            ->actions([
                Actions\ViewAction::make()
                    ->iconButton(),
                Actions\EditAction::make()
                    ->iconButton(),
                Actions\Action::make('cancel')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Cancel Subscription')
                    ->modalDescription('Are you sure you want to cancel this subscription? This action cannot be undone.')
                    ->action(function (SubscriptionItem $record) {
                        $record->update(['status' => SubscriptionItem::STATUS_CANCELLED]);

                        Notification::make()
                            ->success()
                            ->title('Subscription Cancelled')
                            ->body("The subscription for {$record->tenant->name} has been cancelled.")
                            ->send();
                    })
                    ->visible(fn (SubscriptionItem $record) => $record->status === SubscriptionItem::STATUS_ACTIVE),
                Actions\Action::make('reactivate')
                    ->label(fn (SubscriptionItem $record) => $record->status === SubscriptionItem::STATUS_DEACTIVATED
                        ? 'Reaktivieren (SuperAdmin)'
                        : 'Reactivate')
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->form(fn (SubscriptionItem $record) => $record->status === SubscriptionItem::STATUS_DEACTIVATED ? [
                        Forms\Components\Select::make('billing_period')
                            ->label('Abrechnungszeitraum')
                            ->options(['monthly' => 'Monatlich', 'yearly' => 'Jährlich'])
                            ->default('yearly')
                            ->required(),
                        Forms\Components\Placeholder::make('info')
                            ->label('')
                            ->content('Diese Subscription ist deaktiviert. Die Reaktivierung startet eine neue Laufzeit ab heute.'),
                    ] : [])
                    ->requiresConfirmation(fn (SubscriptionItem $record) => $record->status === SubscriptionItem::STATUS_CANCELLED)
                    ->action(function (SubscriptionItem $record, array $data) {
                        $billingPeriod = $data['billing_period'] ?? 'yearly';
                        $record->reactivate($billingPeriod);

                        $record->tenant->clearSubscriptionCache();

                        Notification::make()
                            ->success()
                            ->title('Subscription Reactivated')
                            ->body("The subscription for {$record->tenant->name} has been reactivated.")
                            ->send();
                    })
                    ->visible(fn (SubscriptionItem $record) => $record->status === SubscriptionItem::STATUS_CANCELLED
                        || $record->canBeReactivatedBySuperAdmin()),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    Actions\BulkAction::make('cancel_selected')
                        ->label('Cancel Selected')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $records->each->update(['status' => SubscriptionItem::STATUS_CANCELLED]);

                            Notification::make()
                                ->success()
                                ->title('Subscriptions Cancelled')
                                ->body(count($records).' subscriptions have been cancelled.')
                                ->send();
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubscriptionItems::route('/'),
            'create' => Pages\CreateSubscriptionItem::route('/create'),
            'view' => Pages\ViewSubscriptionItem::route('/{record}'),
            'edit' => Pages\EditSubscriptionItem::route('/{record}/edit'),
        ];
    }
}
