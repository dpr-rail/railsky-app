<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Invoice Summary --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="fi-section-header flex items-center gap-x-3 px-6 py-4 bg-gray-50 dark:bg-white/5">
                <div class="grid flex-1 gap-y-1">
                    <h3 class="fi-section-header-heading text-base font-semibold leading-6 text-gray-950 dark:text-white">
                        Invoice {{ $invoice->invoice_number }}
                    </h3>
                </div>
                <div class="fi-badge flex items-center justify-center gap-x-1 rounded-md text-xs font-medium ring-1 ring-inset px-2 py-1
                    {{ $invoice->isOverdue() ? 'bg-danger-50 text-danger-600 ring-danger-600/10 dark:bg-danger-400/10 dark:text-danger-400 dark:ring-danger-400/30' : 'bg-warning-50 text-warning-600 ring-warning-600/10 dark:bg-warning-400/10 dark:text-warning-400 dark:ring-warning-400/30' }}">
                    {{ $invoice->isOverdue() ? 'Overdue' : 'Unpaid' }}
                </div>
            </div>

            <div class="fi-section-content p-6">
                <dl class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                    <div>
                        <dt class="text-sm font-medium text-gray-600 dark:text-gray-400">Invoice Date</dt>
                        <dd class="mt-1 text-lg font-semibold text-gray-900 dark:text-white">
                            {{ $invoice->invoice_date->format('d.m.Y') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-600 dark:text-gray-400">Due Date</dt>
                        <dd class="mt-1 text-lg font-semibold text-gray-900 dark:text-white">
                            {{ $invoice->due_date->format('d.m.Y') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Amount</dt>
                        <dd class="mt-1 text-3xl font-bold text-gray-900 dark:text-white">
                            &euro;{{ number_format($invoice->total_amount, 2) }}
                        </dd>
                    </div>
                </dl>

                {{-- Line Items --}}
                <div class="mt-6 border-t border-gray-200 dark:border-white/10 pt-6">
                    <h4 class="text-sm font-medium text-gray-900 dark:text-white mb-4">Invoice Items</h4>
                    <table class="w-full">
                        <thead class="border-b border-gray-200 dark:border-white/10">
                            <tr>
                                <th class="text-left text-xs font-medium text-gray-600 dark:text-gray-400 pb-2">Description</th>
                                <th class="text-center text-xs font-medium text-gray-600 dark:text-gray-400 pb-2">Quantity</th>
                                <th class="text-right text-xs font-medium text-gray-600 dark:text-gray-400 pb-2">Unit Price</th>
                                <th class="text-right text-xs font-medium text-gray-600 dark:text-gray-400 pb-2">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoice->line_items as $item)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-3 text-sm text-gray-900 dark:text-white">
                                    {{ $item['description'] }}
                                    @if(isset($item['period_start']) && isset($item['period_end']))
                                        <br><span class="text-xs text-gray-500">Period: {{ $item['period_start'] }} - {{ $item['period_end'] }}</span>
                                    @endif
                                </td>
                                <td class="py-3 text-center text-sm text-gray-900 dark:text-white">{{ $item['quantity'] }}</td>
                                <td class="py-3 text-right text-sm text-gray-900 dark:text-white">&euro;{{ number_format($item['unit_price'], 2) }}</td>
                                <td class="py-3 text-right text-sm font-semibold text-gray-900 dark:text-white">&euro;{{ number_format($item['subtotal'], 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="pt-4 text-right text-sm font-medium text-gray-600 dark:text-gray-400">Subtotal:</td>
                                <td class="pt-4 text-right text-sm font-semibold text-gray-900 dark:text-white">&euro;{{ number_format($invoice->subtotal, 2) }}</td>
                            </tr>
                            @if($invoice->tax_amount > 0)
                            <tr>
                                <td colspan="3" class="pt-2 text-right text-sm font-medium text-gray-600 dark:text-gray-400">Tax:</td>
                                <td class="pt-2 text-right text-sm font-semibold text-gray-900 dark:text-white">&euro;{{ number_format($invoice->tax_amount, 2) }}</td>
                            </tr>
                            @endif
                            <tr class="border-t-2 border-gray-200 dark:border-white/10">
                                <td colspan="3" class="pt-4 text-right text-base font-bold text-gray-900 dark:text-white">Total:</td>
                                <td class="pt-4 text-right text-2xl font-bold text-gray-900 dark:text-white">&euro;{{ number_format($invoice->total_amount, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- Payment Methods --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="fi-section-header flex items-center gap-x-3 px-6 py-4 bg-gray-50 dark:bg-white/5">
                <h3 class="fi-section-header-heading text-base font-semibold leading-6 text-gray-950 dark:text-white">
                    Select Payment Method
                </h3>
            </div>

            <div class="fi-section-content p-6">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {{-- Credit Card --}}
                    @if(in_array('card', $paymentMethods))
                    <button
                        type="button"
                        wire:click="payWithStripe('card')"
                        class="flex flex-col items-center justify-center p-6 border-2 border-gray-200 dark:border-white/10 rounded-lg hover:border-primary-500 dark:hover:border-primary-500 hover:bg-primary-50 dark:hover:bg-primary-400/10 transition-all duration-200 cursor-pointer group"
                    >
                        <svg class="w-12 h-12 text-gray-400 group-hover:text-primary-600 dark:group-hover:text-primary-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                        <span class="text-sm font-medium text-gray-900 dark:text-white">Credit Card</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">Pay securely with Stripe</span>
                    </button>
                    @endif

                    {{-- SEPA Direct Debit --}}
                    @if(in_array('sepa_debit', $paymentMethods))
                    <button
                        type="button"
                        wire:click="payWithStripe('sepa_debit')"
                        class="flex flex-col items-center justify-center p-6 border-2 border-gray-200 dark:border-white/10 rounded-lg hover:border-primary-500 dark:hover:border-primary-500 hover:bg-primary-50 dark:hover:bg-primary-400/10 transition-all duration-200 cursor-pointer group"
                    >
                        <svg class="w-12 h-12 text-gray-400 group-hover:text-primary-600 dark:group-hover:text-primary-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
                        </svg>
                        <span class="text-sm font-medium text-gray-900 dark:text-white">SEPA Direct Debit</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">European bank transfer</span>
                    </button>
                    @endif

                    {{-- Bank Transfer / Invoice --}}
                    @if($allowInvoicePayment)
                    <button
                        type="button"
                        wire:click="selectBankTransfer"
                        class="flex flex-col items-center justify-center p-6 border-2 border-gray-200 dark:border-white/10 rounded-lg hover:border-primary-500 dark:hover:border-primary-500 hover:bg-primary-50 dark:hover:bg-primary-400/10 transition-all duration-200 cursor-pointer group"
                    >
                        <svg class="w-12 h-12 text-gray-400 group-hover:text-primary-600 dark:group-hover:text-primary-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span class="text-sm font-medium text-gray-900 dark:text-white">Bank Transfer</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">Pay via bank transfer</span>
                    </button>
                    @endif
                </div>

                {{-- Bank Transfer Details (shown when selected) --}}
                @if($allowInvoicePayment)
                <div class="mt-6 p-4 bg-blue-50 dark:bg-blue-400/10 border border-blue-200 dark:border-blue-400/30 rounded-lg">
                    <h4 class="text-sm font-semibold text-blue-900 dark:text-blue-400 mb-3">Bank Transfer Details</h4>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-blue-700 dark:text-blue-300 font-medium">Bank Name:</dt>
                            <dd class="text-blue-900 dark:text-blue-200">Your Bank Name</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-blue-700 dark:text-blue-300 font-medium">Account Holder:</dt>
                            <dd class="text-blue-900 dark:text-blue-200">Your Company Name</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-blue-700 dark:text-blue-300 font-medium">IBAN:</dt>
                            <dd class="text-blue-900 dark:text-blue-200 font-mono">DE89 3704 0044 0532 0130 00</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-blue-700 dark:text-blue-300 font-medium">BIC/SWIFT:</dt>
                            <dd class="text-blue-900 dark:text-blue-200 font-mono">COBADEFFXXX</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-blue-700 dark:text-blue-300 font-medium">Reference:</dt>
                            <dd class="text-blue-900 dark:text-blue-200 font-semibold">{{ $invoice->invoice_number }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-blue-700 dark:text-blue-300 font-medium">Amount:</dt>
                            <dd class="text-blue-900 dark:text-blue-200 font-bold">&euro;{{ number_format($invoice->total_amount, 2) }}</dd>
                        </div>
                    </dl>
                    <p class="mt-3 text-xs text-blue-700 dark:text-blue-300">
                        Please include the invoice number ({{ $invoice->invoice_number }}) in the payment reference.
                        Your invoice will be marked as paid once we receive your payment.
                    </p>
                </div>
                @endif
            </div>
        </div>

        {{-- Notes --}}
        @if($invoice->notes)
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="fi-section-content p-6">
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">Notes</h4>
                <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ $invoice->notes }}</p>
            </div>
        </div>
        @endif
    </div>
</x-filament-panels::page>
