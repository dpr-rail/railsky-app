<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\SubscriptionItem;
use Stripe\Stripe;
use Stripe\Customer;
use Stripe\Subscription;
use Stripe\Price;
use Exception;

class SubscriptionService
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    public function createSubscription(Tenant $tenant, string $priceId): array
    {
        try {
            // Create or get Stripe customer
            $customer = $this->getOrCreateStripeCustomer($tenant);

            // Create subscription
            $subscription = Subscription::create([
                'customer' => $customer->id,
                'items' => [
                    ['price' => $priceId],
                ],
                'payment_behavior' => 'default_incomplete',
                'payment_settings' => ['save_default_payment_method' => 'on_subscription'],
                'expand' => ['latest_invoice.payment_intent'],
            ]);

            // Update tenant
            $tenant->update([
                'stripe_customer_id' => $customer->id,
                'stripe_subscription_id' => $subscription->id,
                'subscription_ends_at' => now()->addMonth(),
            ]);

            // Create subscription item record
            SubscriptionItem::create([
                'tenant_id' => $tenant->id,
                'stripe_subscription_id' => $subscription->id,
                'stripe_price_id' => $priceId,
                'quantity' => 1,
                'status' => $subscription->status,
            ]);

            return [
                'success' => true,
                'subscription' => $subscription,
                'client_secret' => $subscription->latest_invoice->payment_intent->client_secret,
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function cancelSubscription(Tenant $tenant): array
    {
        try {
            if (!$tenant->stripe_subscription_id) {
                return [
                    'success' => false,
                    'message' => 'No active subscription found',
                ];
            }

            $subscription = Subscription::retrieve($tenant->stripe_subscription_id);
            $subscription->cancel();

            $tenant->update([
                'status' => 'cancelled',
                'subscription_ends_at' => now(),
            ]);

            SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('stripe_subscription_id', $tenant->stripe_subscription_id)
                ->update(['status' => 'cancelled']);

            return [
                'success' => true,
                'message' => 'Subscription cancelled successfully',
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function updateSubscription(Tenant $tenant, string $newPriceId): array
    {
        try {
            if (!$tenant->stripe_subscription_id) {
                return [
                    'success' => false,
                    'message' => 'No active subscription found',
                ];
            }

            $subscription = Subscription::retrieve($tenant->stripe_subscription_id);

            // Update subscription item
            $subscription = Subscription::update($tenant->stripe_subscription_id, [
                'items' => [
                    [
                        'id' => $subscription->items->data[0]->id,
                        'price' => $newPriceId,
                    ],
                ],
                'proration_behavior' => 'create_prorations',
            ]);

            // Update local records
            SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('stripe_subscription_id', $tenant->stripe_subscription_id)
                ->update([
                    'stripe_price_id' => $newPriceId,
                    'status' => $subscription->status,
                ]);

            return [
                'success' => true,
                'message' => 'Subscription updated successfully',
                'subscription' => $subscription,
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function getSubscriptionStatus(Tenant $tenant): array
    {
        try {
            if (!$tenant->stripe_subscription_id) {
                return [
                    'success' => true,
                    'status' => 'none',
                    'message' => 'No subscription found',
                ];
            }

            $subscription = Subscription::retrieve($tenant->stripe_subscription_id);

            return [
                'success' => true,
                'status' => $subscription->status,
                'current_period_start' => $subscription->current_period_start,
                'current_period_end' => $subscription->current_period_end,
                'subscription' => $subscription,
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function syncWebhook(array $event): array
    {
        try {
            switch ($event['type']) {
                case 'customer.subscription.updated':
                case 'customer.subscription.deleted':
                    $this->handleSubscriptionChange($event['data']['object']);
                    break;

                case 'invoice.payment_succeeded':
                    $this->handlePaymentSucceeded($event['data']['object']);
                    break;

                case 'invoice.payment_failed':
                    $this->handlePaymentFailed($event['data']['object']);
                    break;
            }

            return ['success' => true];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    private function getOrCreateStripeCustomer(Tenant $tenant): Customer
    {
        if ($tenant->stripe_customer_id) {
            try {
                return Customer::retrieve($tenant->stripe_customer_id);
            } catch (Exception $e) {
                // If customer doesn't exist in Stripe, create a new one
            }
        }

        $customer = Customer::create([
            'email' => $tenant->contact_email,
            'name' => $tenant->contact_name,
            'description' => "Customer for tenant: {$tenant->name}",
            'metadata' => [
                'tenant_id' => $tenant->id,
                'tenant_slug' => $tenant->slug,
            ],
        ]);

        $tenant->update(['stripe_customer_id' => $customer->id]);

        return $customer;
    }

    private function handleSubscriptionChange($subscription): void
    {
        $tenant = Tenant::where('stripe_subscription_id', $subscription['id'])->first();
        if (!$tenant) return;

        $tenant->update([
            'status' => $this->mapStripeStatusToTenantStatus($subscription['status']),
            'subscription_ends_at' => $subscription['current_period_end']
                ? now()->createFromTimestamp($subscription['current_period_end'])
                : null,
        ]);

        SubscriptionItem::where('stripe_subscription_id', $subscription['id'])
            ->update(['status' => $subscription['status']]);
    }

    private function handlePaymentSucceeded($invoice): void
    {
        $tenant = Tenant::where('stripe_customer_id', $invoice['customer'])->first();
        if (!$tenant) return;

        $tenant->update([
            'status' => 'active',
            'subscription_ends_at' => now()->createFromTimestamp($invoice['period_end']),
        ]);
    }

    private function handlePaymentFailed($invoice): void
    {
        $tenant = Tenant::where('stripe_customer_id', $invoice['customer'])->first();
        if (!$tenant) return;

        // Could implement grace period logic here
        $tenant->update(['status' => 'suspended']);
    }

    private function mapStripeStatusToTenantStatus(string $stripeStatus): string
    {
        return match ($stripeStatus) {
            'active' => 'active',
            'canceled', 'cancelled' => 'cancelled',
            'incomplete', 'incomplete_expired' => 'suspended',
            'past_due' => 'suspended',
            'unpaid' => 'suspended',
            default => 'suspended',
        };
    }

    public function getAvailablePlans(): array
    {
        return [
            'trial' => [
                'name' => 'Trial',
                'price' => 0,
                'features' => ['Basic infrastructure module', '30-day trial'],
                'stripe_price_id' => null,
            ],
            'basic' => [
                'name' => 'Basic',
                'price' => 99,
                'features' => ['Infrastructure module', 'Up to 100 tracks', 'Email support'],
                'stripe_price_id' => env('STRIPE_PRICE_BASIC'),
            ],
            'professional' => [
                'name' => 'Professional',
                'price' => 299,
                'features' => ['Infrastructure + Personnel modules', 'Unlimited tracks', 'Priority support'],
                'stripe_price_id' => env('STRIPE_PRICE_PROFESSIONAL'),
            ],
            'enterprise' => [
                'name' => 'Enterprise',
                'price' => 999,
                'features' => ['All modules', 'API access', 'Dedicated support', 'Custom integrations'],
                'stripe_price_id' => env('STRIPE_PRICE_ENTERPRISE'),
            ],
        ];
    }
}