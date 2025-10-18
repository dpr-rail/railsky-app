<?php

namespace App\Filament\Admin\Pages;

use App\Models\Invoice;
use App\Models\SystemSetting;
use App\Services\InvoiceService;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;

class InvoicePaymentSuccess extends Page
{
    protected string $view = 'filament.admin.pages.invoice-payment-success';

    protected static bool $shouldRegisterNavigation = false;

    public ?Invoice $invoice = null;
    public bool $paymentVerified = false;
    public ?string $paymentMethod = null;
    public ?string $transactionId = null;

    public function mount($invoice): void
    {
        $this->invoice = Invoice::where('id', $invoice)
            ->where('tenant_id', Auth::user()->tenant_id)
            ->firstOrFail();

        // Get Stripe session ID from URL
        $sessionId = request()->query('session_id');

        if (!$sessionId) {
            Notification::make()
                ->warning()
                ->title('Invalid Payment Session')
                ->body('No payment session found. Please try again.')
                ->send();

            $this->redirect(route('filament.admin.pages.invoice-payment', ['invoice' => $this->invoice->id]));
            return;
        }

        // Verify payment with Stripe
        $this->verifyPayment($sessionId);
    }

    private function verifyPayment(string $sessionId): void
    {
        try {
            $stripeSecretKey = SystemSetting::get('stripe_secret_key');

            if (empty($stripeSecretKey)) {
                throw new \Exception('Stripe configuration error');
            }

            Stripe::setApiKey($stripeSecretKey);

            // Retrieve the session from Stripe
            $session = StripeSession::retrieve([
                'id' => $sessionId,
                'expand' => ['payment_intent'],
            ]);

            // Verify the session belongs to this invoice
            if ($session->client_reference_id != $this->invoice->id) {
                throw new \Exception('Session does not match invoice');
            }

            // Check if payment was successful
            if ($session->payment_status === 'paid') {
                $this->paymentVerified = true;
                $this->transactionId = $session->payment_intent->id ?? $sessionId;

                // Determine payment method
                $this->paymentMethod = match($session->payment_intent->payment_method_types[0] ?? 'card') {
                    'card' => 'Credit Card',
                    'sepa_debit' => 'SEPA Direct Debit',
                    default => 'Stripe Payment',
                };

                // Mark invoice as paid
                $invoiceService = app(InvoiceService::class);
                $invoiceService->markInvoiceAsPaid(
                    $this->invoice,
                    $this->paymentMethod,
                    $this->transactionId
                );

                Notification::make()
                    ->success()
                    ->title('Payment Successful!')
                    ->body("Your payment of €{$this->invoice->total_amount} has been processed successfully.")
                    ->persistent()
                    ->send();
            } else {
                throw new \Exception('Payment not completed');
            }

        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Payment Verification Failed')
                ->body('Error: ' . $e->getMessage())
                ->persistent()
                ->send();

            $this->redirect(route('filament.admin.pages.invoice-payment', ['invoice' => $this->invoice->id]));
        }
    }

    public function getTitle(): string
    {
        return 'Payment Successful';
    }
}
