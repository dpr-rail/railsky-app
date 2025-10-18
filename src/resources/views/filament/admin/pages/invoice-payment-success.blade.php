<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Success Message --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 overflow-hidden">
            <div class="fi-section-content p-8 text-center">
                {{-- Success Icon --}}
                <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-success-100 dark:bg-success-400/10 mb-4">
                    <svg class="h-10 w-10 text-success-600 dark:text-success-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>

                <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">
                    Payment Successful!
                </h2>

                <p class="text-gray-600 dark:text-gray-400 mb-6">
                    Your payment has been processed successfully.
                </p>

                {{-- Payment Details --}}
                @if($paymentVerified)
                <div class="max-w-md mx-auto bg-gray-50 dark:bg-white/5 rounded-lg p-6 mb-6">
                    <dl class="space-y-3">
                        <div class="flex justify-between text-sm">
                            <dt class="text-gray-600 dark:text-gray-400">Invoice Number:</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">{{ $invoice->invoice_number }}</dd>
                        </div>
                        <div class="flex justify-between text-sm">
                            <dt class="text-gray-600 dark:text-gray-400">Amount Paid:</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">&euro;{{ number_format($invoice->total_amount, 2) }}</dd>
                        </div>
                        @if($paymentMethod)
                        <div class="flex justify-between text-sm">
                            <dt class="text-gray-600 dark:text-gray-400">Payment Method:</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">{{ $paymentMethod }}</dd>
                        </div>
                        @endif
                        @if($transactionId)
                        <div class="flex justify-between text-sm">
                            <dt class="text-gray-600 dark:text-gray-400">Transaction ID:</dt>
                            <dd class="font-mono text-xs text-gray-900 dark:text-white">{{ $transactionId }}</dd>
                        </div>
                        @endif
                        <div class="flex justify-between text-sm">
                            <dt class="text-gray-600 dark:text-gray-400">Payment Date:</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">{{ $invoice->paid_at->format('d.m.Y H:i') }}</dd>
                        </div>
                    </dl>
                </div>
                @endif

                {{-- Actions --}}
                <div class="flex flex-col sm:flex-row gap-3 justify-center">
                    <a
                        href="{{ route('filament.admin.resources.invoices.view', ['record' => $invoice->id]) }}"
                        class="fi-btn relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 rounded-lg fi-color-custom fi-btn-color-primary fi-size-md fi-btn-size-md gap-1.5 px-4 py-2.5 text-sm inline-grid shadow-sm bg-custom-600 text-white hover:bg-custom-500 focus-visible:ring-custom-500/50 dark:bg-custom-500 dark:hover:bg-custom-400 dark:focus-visible:ring-custom-400/50"
                        style="--c-400:var(--primary-400);--c-500:var(--primary-500);--c-600:var(--primary-600);"
                    >
                        View Invoice
                    </a>

                    <a
                        href="{{ route('filament.admin.resources.invoices.index') }}"
                        class="fi-btn relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 rounded-lg fi-color-gray fi-btn-color-gray fi-size-md fi-btn-size-md gap-1.5 px-4 py-2.5 text-sm inline-grid shadow-sm bg-white text-gray-950 hover:bg-gray-50 dark:bg-white/5 dark:text-white dark:hover:bg-white/10 ring-1 ring-gray-950/10 dark:ring-white/20"
                    >
                        Back to Invoices
                    </a>
                </div>

                {{-- Confirmation Email Notice --}}
                <p class="mt-6 text-xs text-gray-500 dark:text-gray-400">
                    A confirmation email with your receipt has been sent to your registered email address.
                </p>
            </div>
        </div>

        {{-- Next Steps --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="fi-section-content p-6">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">What happens next?</h3>
                <ul class="space-y-3 text-sm text-gray-600 dark:text-gray-400">
                    <li class="flex items-start">
                        <svg class="h-5 w-5 text-success-500 dark:text-success-400 mr-3 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Your subscription is now active and all features are immediately available.</span>
                    </li>
                    <li class="flex items-start">
                        <svg class="h-5 w-5 text-success-500 dark:text-success-400 mr-3 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>You will receive a confirmation email with your invoice and payment receipt.</span>
                    </li>
                    <li class="flex items-start">
                        <svg class="h-5 w-5 text-success-500 dark:text-success-400 mr-3 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>You can download your invoice as PDF anytime from the invoices page.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</x-filament-panels::page>
