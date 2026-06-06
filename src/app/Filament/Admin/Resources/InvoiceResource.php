<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InvoiceResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\Invoice;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InvoiceResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = Invoice::class;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return false;
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    public static function getNavigationLabel(): string
    {
        return 'Invoices';
    }

    public static function getLabel(): string
    {
        return 'Invoice';
    }

    public static function getPluralLabel(): string
    {
        return 'Invoices';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Billing';
    }

    public static function getEloquentQuery(): Builder
    {
        // Filter invoices to show only current tenant's invoices
        return parent::getEloquentQuery();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Invoice Information')
                    ->schema([
                        Forms\Components\TextInput::make('invoice_number')
                            ->label('Invoice Number')
                            ->disabled(),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                Invoice::STATUS_DRAFT => 'Draft',
                                Invoice::STATUS_SENT => 'Sent',
                                Invoice::STATUS_PAID => 'Paid',
                                Invoice::STATUS_OVERDUE => 'Overdue',
                                Invoice::STATUS_CANCELLED => 'Cancelled',
                            ])
                            ->disabled(),
                    ])->columns(2),

                Section::make('Amounts')
                    ->schema([
                        Forms\Components\TextInput::make('subtotal')
                            ->label('Subtotal')
                            ->numeric()
                            ->prefix('€')
                            ->disabled(),
                        Forms\Components\TextInput::make('tax_amount')
                            ->label('Tax Amount')
                            ->numeric()
                            ->prefix('€')
                            ->disabled(),
                        Forms\Components\TextInput::make('total_amount')
                            ->label('Total Amount')
                            ->numeric()
                            ->prefix('€')
                            ->disabled(),
                        Forms\Components\TextInput::make('currency')
                            ->label('Currency')
                            ->disabled(),
                    ])->columns(2),

                Section::make('Dates')
                    ->schema([
                        Forms\Components\DatePicker::make('invoice_date')
                            ->label('Invoice Date')
                            ->disabled(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Due Date')
                            ->disabled(),
                        Forms\Components\DatePicker::make('paid_at')
                            ->label('Paid At')
                            ->disabled(),
                        Forms\Components\TextInput::make('payment_method')
                            ->label('Payment Method')
                            ->disabled(),
                    ])->columns(2),

                Section::make('Line Items')
                    ->schema([
                        Forms\Components\Placeholder::make('line_items_display')
                            ->label('')
                            ->content(function ($record) {
                                if (! $record || ! $record->line_items) {
                                    return 'No line items';
                                }

                                $html = '<table class="w-full border-collapse">';
                                $html .= '<thead><tr class="border-b">';
                                $html .= '<th class="text-left p-2">Description</th>';
                                $html .= '<th class="text-center p-2">Quantity</th>';
                                $html .= '<th class="text-right p-2">Unit Price</th>';
                                $html .= '<th class="text-right p-2">Total</th>';
                                $html .= '</tr></thead><tbody>';

                                foreach ($record->line_items as $item) {
                                    $html .= '<tr class="border-b">';
                                    $html .= '<td class="p-2">'.htmlspecialchars($item['description']).'</td>';
                                    $html .= '<td class="text-center p-2">'.$item['quantity'].'</td>';
                                    $html .= '<td class="text-right p-2">€'.number_format($item['unit_price'], 2).'</td>';
                                    $html .= '<td class="text-right p-2">€'.number_format($item['subtotal'], 2).'</td>';
                                    $html .= '</tr>';
                                }

                                $html .= '</tbody></table>';

                                return new \Illuminate\Support\HtmlString($html);
                            }),
                    ]),

                Section::make('Additional Information')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->rows(3)
                            ->disabled()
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
                Tables\Columns\TextColumn::make('invoice_date')
                    ->label('Date')
                    ->date('d.m.Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date('d.m.Y')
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
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('Not paid'),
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
                Tables\Filters\Filter::make('unpaid')
                    ->label('Unpaid Only')
                    ->query(fn ($query) => $query->whereIn('status', [
                        Invoice::STATUS_DRAFT,
                        Invoice::STATUS_SENT,
                        Invoice::STATUS_OVERDUE,
                    ])),
            ])
            ->actions([
                Actions\ViewAction::make()
                    ->iconButton(),
                Actions\Action::make('payNow')
                    ->label('Pay Now')
                    ->icon('heroicon-o-credit-card')
                    ->color('success')
                    ->url(fn (Invoice $record) => route('filament.admin.pages.invoice-payment', ['invoice' => $record->id]))
                    ->visible(fn (Invoice $record) => ! $record->isPaid() && $record->status !== Invoice::STATUS_CANCELLED),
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
            'view' => Pages\ViewInvoice::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        // Tenants cannot create invoices manually
        return false;
    }

    public static function canEdit($record): bool
    {
        // Tenants cannot edit invoices
        return false;
    }

    public static function canDelete($record): bool
    {
        // Tenants cannot delete invoices
        return false;
    }
}
