<?php

namespace App\Filament\Admin\Resources\InvoiceResource\Pages;

use App\Filament\Admin\Resources\InvoiceResource;
use App\Models\Invoice;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('payNow')
                ->label('Pay Now')
                ->icon('heroicon-o-credit-card')
                ->color('success')
                ->url(fn (Invoice $record) => route('filament.admin.pages.invoice-payment', ['invoice' => $record->id]))
                ->visible(fn (Invoice $record) => ! $record->isPaid() && $record->status !== Invoice::STATUS_CANCELLED),

            Actions\Action::make('downloadPdf')
                ->label('Download PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->url(fn (Invoice $record) => route('invoices.pdf', ['invoice' => $record->id]))
                ->openUrlInNewTab()
                ->visible(fn (Invoice $record) => $record->status !== Invoice::STATUS_DRAFT),
        ];
    }
}
