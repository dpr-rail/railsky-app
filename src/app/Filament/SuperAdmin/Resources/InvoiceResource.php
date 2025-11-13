<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\InvoiceResource\Pages;
use App\Models\Invoice;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.invoice.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.invoice.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.invoice.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.billing_subscriptions');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Invoice Information')
                    ->schema([
                        Forms\Components\Select::make('tenant_id')
                            ->label('Tenant')
                            ->relationship('tenant', 'name')
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('subscription_id')
                            ->label('Subscription')
                            ->relationship('subscription', 'type')
                            ->required(),
                        Forms\Components\TextInput::make('invoice_number')
                            ->label('Invoice Number')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->default(fn () => Invoice::generateInvoiceNumber()),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                Invoice::STATUS_DRAFT => 'Draft',
                                Invoice::STATUS_SENT => 'Sent',
                                Invoice::STATUS_PAID => 'Paid',
                                Invoice::STATUS_OVERDUE => 'Overdue',
                                Invoice::STATUS_CANCELLED => 'Cancelled',
                            ])
                            ->required()
                            ->default(Invoice::STATUS_DRAFT),
                    ])->columns(2),

                Section::make('Amounts')
                    ->schema([
                        Forms\Components\TextInput::make('subtotal')
                            ->label('Subtotal')
                            ->required()
                            ->numeric()
                            ->prefix('€')
                            ->step(0.01),
                        Forms\Components\TextInput::make('tax_amount')
                            ->label('Tax Amount')
                            ->numeric()
                            ->prefix('€')
                            ->step(0.01)
                            ->default(0),
                        Forms\Components\TextInput::make('total_amount')
                            ->label('Total Amount')
                            ->required()
                            ->numeric()
                            ->prefix('€')
                            ->step(0.01),
                        Forms\Components\Select::make('currency')
                            ->label('Currency')
                            ->options([
                                'EUR' => 'Euro (€)',
                                'USD' => 'US Dollar ($)',
                                'GBP' => 'British Pound (£)',
                            ])
                            ->default('EUR')
                            ->required(),
                    ])->columns(2),

                Section::make('Dates')
                    ->schema([
                        Forms\Components\DatePicker::make('invoice_date')
                            ->label('Invoice Date')
                            ->required()
                            ->default(now()),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Due Date')
                            ->required()
                            ->default(now()->addDays(30)),
                        Forms\Components\DatePicker::make('paid_at')
                            ->label('Paid At')
                            ->nullable(),
                        Forms\Components\TextInput::make('payment_method')
                            ->label('Payment Method')
                            ->maxLength(255),
                    ])->columns(2),

                Section::make('Additional Information')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\KeyValue::make('billing_address')
                            ->label('Billing Address')
                            ->keyLabel('Field')
                            ->valueLabel('Value')
                            ->columnSpanFull(),
                        Forms\Components\Repeater::make('line_items')
                            ->label('Line Items')
                            ->schema([
                                Forms\Components\TextInput::make('description')
                                    ->label('Description')
                                    ->required(),
                                Forms\Components\TextInput::make('quantity')
                                    ->label('Quantity')
                                    ->numeric()
                                    ->required()
                                    ->default(1),
                                Forms\Components\TextInput::make('unit_price')
                                    ->label('Unit Price')
                                    ->numeric()
                                    ->required()
                                    ->prefix('€'),
                                Forms\Components\TextInput::make('total')
                                    ->label('Total')
                                    ->numeric()
                                    ->required()
                                    ->prefix('€'),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Invoice #')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tenant.name')
                    ->label('Tenant')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('invoice_date')
                    ->label('Date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Invoice::STATUS_PAID => 'success',
                        Invoice::STATUS_OVERDUE => 'danger',
                        Invoice::STATUS_SENT => 'info',
                        Invoice::STATUS_DRAFT => 'gray',
                        Invoice::STATUS_CANCELLED => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Paid')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        Invoice::STATUS_DRAFT => 'Draft',
                        Invoice::STATUS_SENT => 'Sent',
                        Invoice::STATUS_PAID => 'Paid',
                        Invoice::STATUS_OVERDUE => 'Overdue',
                        Invoice::STATUS_CANCELLED => 'Cancelled',
                    ]),
                Tables\Filters\Filter::make('overdue')
                    ->label('Overdue Only')
                    ->query(fn ($query) => $query->where('status', Invoice::STATUS_OVERDUE)
                        ->orWhere(function ($q) {
                            $q->whereNotIn('status', [Invoice::STATUS_PAID, Invoice::STATUS_CANCELLED])
                                ->where('due_date', '<', now());
                        })),
            ])
            ->actions([
                Actions\ViewAction::make()
                    ->iconButton(),
                Actions\EditAction::make()
                    ->iconButton(),
                Actions\Action::make('markAsPaid')
                    ->label('Mark as Paid')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(fn (Invoice $record) => $record->markAsPaid())
                    ->visible(fn (Invoice $record) => ! $record->isPaid()),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('invoice_date', 'desc');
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
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'view' => Pages\ViewInvoice::route('/{record}'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}
