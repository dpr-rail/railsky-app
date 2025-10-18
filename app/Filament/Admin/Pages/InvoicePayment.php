<?php

namespace App\Filament\Admin\Pages;

use App\Models\Invoice;
use App\Models\SystemSetting;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;

class InvoicePayment extends Page
{
    protected string $view = 'filament.admin.pages.invoice-payment';

    protected static bool $shouldRegisterNavigation = false;

    public ?Invoice $invoice = null;
    public array $paymentMethods = [];
    public bool $allowInvoicePayment = false;

    public function mount($invoice): void
    {
        $this->invoice = Invoice::where('id', $invoice)
            ->where('tenant_id', Auth::user()->tenant_id)
            ->firstOrFail();

        // Check if invoice is already paid
        if ($this->invoice->isPaid()) {
            Notification::make()
                ->success()
                ->title('Invoice Already Paid')
                ->body('This invoice has already been paid.')
                ->send();

            $this->redirect(route('filament.admin.resources.invoices.view', ['record' => $this->invoice]));
            return;
        }

        // Load payment settings
        $this->paymentMethods = json_decode(SystemSetting::get('payment_methods', '["card", "sepa_debit"]'), true);
        $this->allowInvoicePayment = SystemSetting::get('allow_invoice_payment', true);
    }

    public function getTitle(): string
    {
        return 'Pay Invoice ' . ($this->invoice ? $this->invoice->invoice_number : '');
    }

    public function payWithStripe(string $paymentMethod): void
    {
        try {
            $tenant = Auth::user()->tenant;

            // Get Stripe settings
            $stripeSecretKey = SystemSetting::get('stripe_secret_key');

            if (empty($stripeSecretKey)) {
                Notification::make()
                    ->danger()
                    ->title('Payment Configuration Error')
                    ->body('Stripe payment is not configured. Please contact support.')
                    ->send();
                return;
            }

            Stripe::setApiKey($stripeSecretKey);

            // Prepare line items for Stripe
            $lineItems = [];
            foreach ($this->invoice->line_items as $item) {
                $lineItems[] = [
                    'price_data' => [
                        'currency' => strtolower($this->invoice->currency),
                        'product_data' => [
                            'name' => $item['description'],
                            'description' => isset($item['period_start']) && isset($item['period_end'])
                                ? "Period: {$item['period_start']} to {$item['period_end']}"
                                : null,
                        ],
                        'unit_amount' => round($item['unit_price'] * 100), // Convert to cents
                    ],
                    'quantity' => $item['quantity'],
                ];
            }

            // Add tax if applicable
            if ($this->invoice->tax_amount > 0) {
                $lineItems[] = [
                    'price_data' => [
                        'currency' => strtolower($this->invoice->currency),
                        'product_data' => [
                            'name' => SystemSetting::get('tax_name', 'Tax'),
                        ],
                        'unit_amount' => round($this->invoice->tax_amount * 100),
                    ],
                    'quantity' => 1,
                ];
            }

            // Create Stripe Checkout Session
            $session = StripeSession::create([
                'payment_method_types' => [$paymentMethod],
                'line_items' => $lineItems,
                'mode' => 'payment',
                'success_url' => route('filament.admin.pages.invoice-payment-success', ['invoice' => $this->invoice->id]) . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('filament.admin.pages.invoice-payment', ['invoice' => $this->invoice->id]),
                'client_reference_id' => $this->invoice->id,
                'customer_email' => $tenant->contact_email,
                'metadata' => [
                    'invoice_id' => $this->invoice->id,
                    'invoice_number' => $this->invoice->invoice_number,
                    'tenant_id' => $tenant->id,
                ],
            ]);

            // Store session ID temporarily
            session()->put("stripe_session_{$this->invoice->id}", $session->id);

            // Redirect to Stripe Checkout
            $this->redirect($session->url);

        } catch (\Stripe\Exception\ApiErrorException $e) {
            Notification::make()
                ->danger()
                ->title('Payment Error')
                ->body('Stripe error: ' . $e->getMessage())
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Payment Error')
                ->body('Error: ' . $e->getMessage())
                ->send();
        }
    }

    public function selectBankTransfer(): void
    {
        Notification::make()
            ->info()
            ->title('Bank Transfer Selected')
            ->body('Please use the bank details shown below to complete your payment. Once we receive your payment, your invoice will be marked as paid.')
            ->persistent()
            ->send();
    }
}
