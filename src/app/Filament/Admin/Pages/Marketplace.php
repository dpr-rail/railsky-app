<?php

namespace App\Filament\Admin\Pages;

use App\Models\BillableItem;
use App\Models\CombinationDiscount;
use App\Models\SubscriptionItem;
use App\Services\InvoiceService;
use App\Services\TenantDataDeletionService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class Marketplace extends Page
{
    protected string $view = 'filament.admin.pages.marketplace';

    protected static ?int $navigationSort = 10;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-shopping-cart';
    }

    public static function getNavigationLabel(): string
    {
        return 'Marketplace';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Administration';
    }

    public function getTitle(): string
    {
        return 'Marketplace';
    }

    public function mount(): void
    {
        // Load all active billable items grouped by type
        $this->loadItems();
    }

    public function loadItems(): void
    {
        // This will be called from the view
    }

    public function getModules()
    {
        $modules = BillableItem::where('item_type', BillableItem::TYPE_MODULE)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function ($item) {
                $enriched = $this->enrichItemWithSubscriptionStatus($item);

                // Load available features for this module
                $enriched->available_features = BillableItem::where('item_type', BillableItem::TYPE_FEATURE)
                    ->where('requires_module', $item->code)
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get()
                    ->map(function ($feature) {
                        return $this->enrichItemWithSubscriptionStatus($feature);
                    });

                // Load operating units for this module
                $enriched->operating_units = BillableItem::where('item_type', BillableItem::TYPE_OPERATING_UNIT)
                    ->where('requires_module', $item->code)
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get()
                    ->map(function ($operatingUnit) {
                        return $this->enrichItemWithSubscriptionStatus($operatingUnit);
                    });

                return $enriched;
            });

        return $modules;
    }

    /**
     * Get available combination discounts
     */
    public function getCombinationDiscounts()
    {
        return CombinationDiscount::where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('valid_from')
                    ->orWhere('valid_from', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('valid_until')
                    ->orWhere('valid_until', '>=', now());
            })
            ->with('modules')
            ->get();
    }

    public function getFeatures()
    {
        return BillableItem::where('item_type', BillableItem::TYPE_FEATURE)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function ($item) {
                return $this->enrichItemWithSubscriptionStatus($item);
            });
    }

    public function getOperatingUnits()
    {
        return BillableItem::where('item_type', BillableItem::TYPE_OPERATING_UNIT)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function ($item) {
                return $this->enrichItemWithSubscriptionStatus($item);
            });
    }

    protected function enrichItemWithSubscriptionStatus($item)
    {
        $tenant = current_tenant();

        // Get subscription regardless of status (to show expired/deactivated ones too)
        $subscription = SubscriptionItem::where('tenant_id', $tenant->id)
            ->where('item_code', $item->code)
            ->whereIn('status', [
                SubscriptionItem::STATUS_ACTIVE,
                SubscriptionItem::STATUS_EXPIRED,
                SubscriptionItem::STATUS_CANCELLED,
                SubscriptionItem::STATUS_READ_ONLY,
                SubscriptionItem::STATUS_DEACTIVATED,
            ])
            ->orderBy('updated_at', 'desc')
            ->first();

        // A subscription is "subscribed" if it's active (even if cancellation is pending)
        // This allows showing the subscribed card with "revert cancellation" button
        $item->is_subscribed = $subscription &&
                               $subscription->status === SubscriptionItem::STATUS_ACTIVE;
        $item->subscription = $subscription;
        $item->current_quantity = $subscription ? $subscription->quantity : 0;

        return $item;
    }

    public function bookMultipleModules(array $moduleCodes, string $billingPeriod = 'yearly', bool $isTrial = false): void
    {
        try {
            $tenant = current_tenant();

            if (empty($moduleCodes)) {
                Notification::make()
                    ->warning()
                    ->title('No modules selected')
                    ->body('Please select at least one module.')
                    ->send();

                return;
            }

            // Check for already subscribed modules
            $alreadySubscribed = SubscriptionItem::where('tenant_id', $tenant->id)
                ->whereIn('item_code', $moduleCodes)
                ->where('status', SubscriptionItem::STATUS_ACTIVE)
                ->pluck('item_code')
                ->toArray();

            if (! empty($alreadySubscribed)) {
                $subscribedModules = BillableItem::whereIn('code', $alreadySubscribed)->pluck('name')->toArray();
                Notification::make()
                    ->warning()
                    ->title('Already Subscribed')
                    ->body('You are already subscribed to: '.implode(', ', $subscribedModules))
                    ->send();

                return;
            }

            DB::beginTransaction();

            $subscriptionEnd = $isTrial ? now()->addDays(30) : ($billingPeriod === 'monthly' ? now()->addMonth() : now()->addYear());
            $createdSubscriptions = [];
            $totalPrice = 0;

            // Create subscriptions for all selected modules
            foreach ($moduleCodes as $moduleCode) {
                $module = BillableItem::where('code', $moduleCode)->firstOrFail();
                $unitPrice = $billingPeriod === 'monthly' ? $module->price_monthly : $module->price_yearly;
                $stripePriceId = $billingPeriod === 'monthly' ? $module->stripe_price_id_monthly : $module->stripe_price_id_yearly;

                $moduleSubscription = SubscriptionItem::create([
                    'tenant_id' => $tenant->id,
                    'item_type' => $module->item_type,
                    'item_code' => $module->code,
                    'item_name' => $module->name,
                    'quantity' => 1,
                    'unit_price' => $unitPrice,
                    'billing_period' => $billingPeriod,
                    'total_price' => $unitPrice,
                    'subscription_start' => now(),
                    'subscription_end' => $subscriptionEnd,
                    'is_trial' => $isTrial,
                    'status' => SubscriptionItem::STATUS_ACTIVE,
                    'stripe_price_id' => $stripePriceId,
                ]);

                $createdSubscriptions[] = [
                    'subscription' => $moduleSubscription,
                    'item' => $module,
                ];

                $totalPrice += $unitPrice;
            }

            // Check for combination discount
            $activeModuleCodes = SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('item_type', BillableItem::TYPE_MODULE)
                ->where('status', SubscriptionItem::STATUS_ACTIVE)
                ->pluck('item_code')
                ->toArray();

            $appliedDiscount = CombinationDiscount::getBestDiscountForModules($activeModuleCodes, $totalPrice);

            // Create ONE invoice for all subscriptions in this order
            $invoiceService = app(InvoiceService::class);
            $invoice = $invoiceService->createInvoiceForMultipleSubscriptions(
                $tenant,
                $createdSubscriptions,
                $appliedDiscount
            );

            DB::commit();

            $moduleNames = array_map(fn ($s) => $s['item']->name, $createdSubscriptions);
            $message = 'Successfully subscribed to '.implode(', ', $moduleNames);

            if ($appliedDiscount) {
                if ($appliedDiscount->discount_type === 'percentage') {
                    $message .= " 🎉 Bundle-Rabatt: -{$appliedDiscount->discount_value}% ({$appliedDiscount->name})";
                } else {
                    $message .= ' 🎉 Bundle-Rabatt: -€'.number_format($appliedDiscount->discount_value, 2)." ({$appliedDiscount->name})";
                }
            }

            if ($isTrial) {
                $message .= '. Your 30-day trial has started.';
            } else {
                $message .= ". Invoice created: {$invoice->invoice_number}";
            }

            Notification::make()
                ->success()
                ->title($isTrial ? 'Trial Started!' : 'Subscriptions Created!')
                ->body($message)
                ->send();

            $this->redirect(static::getUrl());

        } catch (\Exception $e) {
            DB::rollBack();

            Notification::make()
                ->danger()
                ->title('Booking Failed')
                ->body('Error: '.$e->getMessage())
                ->send();
        }
    }

    public function bookModuleWithFeatures(string $moduleCode, array $featureCodes = [], int $operatingUnits = 1, bool $isTrial = false, string $billingPeriod = 'yearly'): void
    {
        try {
            $tenant = current_tenant();

            // Check if module is already actively subscribed
            $existingModuleSubscription = SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('item_code', $moduleCode)
                ->where('status', SubscriptionItem::STATUS_ACTIVE)
                ->first();

            if ($existingModuleSubscription) {
                Notification::make()
                    ->warning()
                    ->title('Already Subscribed')
                    ->body('You already have an active subscription for this module.')
                    ->send();

                return;
            }

            // Check for an expired/cancelled/read_only subscription that can be reactivated
            $expiredSubscription = SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('item_code', $moduleCode)
                ->whereIn('status', [
                    SubscriptionItem::STATUS_EXPIRED,
                    SubscriptionItem::STATUS_CANCELLED,
                    SubscriptionItem::STATUS_READ_ONLY,
                    SubscriptionItem::STATUS_DEACTIVATED,
                ])
                ->first();

            DB::beginTransaction();

            // If there's an expired subscription, reactivate it instead of creating a new one
            if ($expiredSubscription) {
                $expiredSubscription->reactivate($billingPeriod, $isTrial);
                $moduleSubscription = $expiredSubscription;

                $invoiceService = app(InvoiceService::class);
                $module = BillableItem::where('code', $moduleCode)->firstOrFail();
                $invoice = $invoiceService->createInvoiceForSubscription($tenant, $moduleSubscription, $module);

                DB::commit();

                Notification::make()
                    ->success()
                    ->title('Subscription Reactivated!')
                    ->body("Successfully reactivated subscription to {$module->name}. Invoice {$invoice->invoice_number} has been created.")
                    ->send();

                $this->redirect(static::getUrl());

                return;
            }

            DB::rollBack();
            DB::beginTransaction();

            // Subscribe to the module
            $module = BillableItem::where('code', $moduleCode)->firstOrFail();
            $subscriptionEnd = $isTrial ? now()->addDays(30) : ($billingPeriod === 'monthly' ? now()->addMonth() : now()->addYear());
            $unitPrice = $billingPeriod === 'monthly' ? $module->price_monthly : $module->price_yearly;
            $stripePriceId = $billingPeriod === 'monthly' ? $module->stripe_price_id_monthly : $module->stripe_price_id_yearly;

            $moduleSubscription = SubscriptionItem::create([
                'tenant_id' => $tenant->id,
                'item_type' => $module->item_type,
                'item_code' => $module->code,
                'item_name' => $module->name,
                'quantity' => 1,
                'unit_price' => $unitPrice,
                'billing_period' => $billingPeriod,
                'total_price' => $unitPrice,
                'subscription_start' => now(),
                'subscription_end' => $subscriptionEnd,
                'is_trial' => $isTrial,
                'status' => SubscriptionItem::STATUS_ACTIVE,
                'stripe_price_id' => $stripePriceId,
            ]);

            // Check for combination discounts after creating subscription
            // Get all active module subscriptions for this tenant
            $activeModuleCodes = SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('item_type', BillableItem::TYPE_MODULE)
                ->where('status', SubscriptionItem::STATUS_ACTIVE)
                ->pluck('item_code')
                ->toArray();

            // Calculate total price for all modules
            $totalModulePrice = SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('item_type', BillableItem::TYPE_MODULE)
                ->where('status', SubscriptionItem::STATUS_ACTIVE)
                ->sum('total_price');

            // Find best applicable combination discount
            $appliedDiscount = CombinationDiscount::getBestDiscountForModules($activeModuleCodes, $totalModulePrice);

            // Collect all created subscriptions for ONE invoice
            $createdSubscriptions = [
                ['subscription' => $moduleSubscription, 'item' => $module],
            ];

            // Subscribe to selected features
            $subscribedFeatures = [];
            foreach ($featureCodes as $featureCode) {
                $feature = BillableItem::where('code', $featureCode)
                    ->where('item_type', BillableItem::TYPE_FEATURE)
                    ->first();

                if ($feature) {
                    $featureUnitPrice = $billingPeriod === 'monthly' ? $feature->price_monthly : $feature->price_yearly;
                    $featureStripePriceId = $billingPeriod === 'monthly' ? $feature->stripe_price_id_monthly : $feature->stripe_price_id_yearly;

                    $featureSubscription = SubscriptionItem::create([
                        'tenant_id' => $tenant->id,
                        'item_type' => $feature->item_type,
                        'item_code' => $feature->code,
                        'item_name' => $feature->name,
                        'quantity' => 1,
                        'unit_price' => $featureUnitPrice,
                        'billing_period' => $billingPeriod,
                        'total_price' => $featureUnitPrice,
                        'subscription_start' => now(),
                        'subscription_end' => $subscriptionEnd,
                        'is_trial' => $isTrial,
                        'status' => SubscriptionItem::STATUS_ACTIVE,
                        'stripe_price_id' => $featureStripePriceId,
                    ]);

                    $createdSubscriptions[] = ['subscription' => $featureSubscription, 'item' => $feature];
                    $subscribedFeatures[] = $feature->name;
                }
            }

            // Subscribe to additional operating units (first one is included in module)
            if ($operatingUnits > 1) {
                $operatingUnit = BillableItem::where('item_type', BillableItem::TYPE_OPERATING_UNIT)
                    ->where('requires_module', $moduleCode)
                    ->where('is_active', true)
                    ->first();

                if ($operatingUnit) {
                    $additionalUnits = $operatingUnits - 1; // First unit is included
                    $operatingUnitPrice = $billingPeriod === 'monthly' ? $operatingUnit->price_monthly : $operatingUnit->price_yearly;
                    $operatingUnitStripePriceId = $billingPeriod === 'monthly' ? $operatingUnit->stripe_price_id_monthly : $operatingUnit->stripe_price_id_yearly;

                    $operatingUnitSubscription = SubscriptionItem::create([
                        'tenant_id' => $tenant->id,
                        'item_type' => $operatingUnit->item_type,
                        'item_code' => $operatingUnit->code,
                        'item_name' => $operatingUnit->name,
                        'quantity' => $additionalUnits,
                        'unit_price' => $operatingUnitPrice,
                        'billing_period' => $billingPeriod,
                        'total_price' => $operatingUnitPrice * $additionalUnits,
                        'subscription_start' => now(),
                        'subscription_end' => $subscriptionEnd,
                        'is_trial' => $isTrial,
                        'status' => SubscriptionItem::STATUS_ACTIVE,
                        'stripe_price_id' => $operatingUnitStripePriceId,
                    ]);

                    $createdSubscriptions[] = ['subscription' => $operatingUnitSubscription, 'item' => $operatingUnit];
                }
            }

            // Create ONE invoice for all items in this order
            $invoiceService = app(InvoiceService::class);
            $invoice = $invoiceService->createInvoiceForMultipleSubscriptions(
                $tenant,
                $createdSubscriptions,
                $appliedDiscount
            );

            DB::commit();

            $message = "Successfully subscribed to {$module->name}";
            if ($operatingUnits > 1) {
                $message .= " with {$operatingUnits} operating units";
            }
            if (count($subscribedFeatures) > 0) {
                $message .= ' and features: '.implode(', ', $subscribedFeatures);
            }
            if ($appliedDiscount) {
                if ($appliedDiscount->discount_type === 'percentage') {
                    $message .= " 🎉 Bundle-Rabatt: -{$appliedDiscount->discount_value}% ({$appliedDiscount->name})";
                } else {
                    $message .= ' 🎉 Bundle-Rabatt: -€'.number_format($appliedDiscount->discount_value, 2)." ({$appliedDiscount->name})";
                }
            }
            if ($isTrial) {
                $message .= '. Your 30-day trial has started.';
            } else {
                $message .= ". Invoice {$invoice->invoice_number} has been created.";
            }

            Notification::make()
                ->success()
                ->title($isTrial ? 'Trial Started!' : 'Subscription Created!')
                ->body($message)
                ->send();

            $this->redirect(static::getUrl());

        } catch (\Exception $e) {
            DB::rollBack();

            Notification::make()
                ->danger()
                ->title('Booking Failed')
                ->body('Error: '.$e->getMessage())
                ->send();
        }
    }

    public function bookItem(string $itemCode, bool $isTrial = false, string $billingPeriod = 'yearly'): void
    {
        try {
            $tenant = current_tenant();
            $item = BillableItem::where('code', $itemCode)->firstOrFail();

            // Check if already subscribed
            $existingSubscription = SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('item_code', $itemCode)
                ->where('status', SubscriptionItem::STATUS_ACTIVE)
                ->first();

            if ($existingSubscription) {
                Notification::make()
                    ->warning()
                    ->title('Already Subscribed')
                    ->body("You already have an active subscription for {$item->name}.")
                    ->send();

                return;
            }

            // Check if module is required for features and get module subscription
            $moduleSubscription = null;
            if ($item->item_type === BillableItem::TYPE_FEATURE && $item->requires_module) {
                $moduleSubscription = SubscriptionItem::where('tenant_id', $tenant->id)
                    ->where('item_code', $item->requires_module)
                    ->where('status', SubscriptionItem::STATUS_ACTIVE)
                    ->first();

                if (! $moduleSubscription) {
                    $requiredModule = BillableItem::where('code', $item->requires_module)->first();
                    Notification::make()
                        ->danger()
                        ->title('Module Required')
                        ->body("You need to subscribe to {$requiredModule->name} before adding this feature.")
                        ->send();

                    return;
                }
            }

            DB::beginTransaction();

            // Determine subscription period and pricing based on billing period
            // For features, use the module's subscription end date
            if ($moduleSubscription) {
                $subscriptionEnd = $moduleSubscription->subscription_end;
                $billingPeriod = $moduleSubscription->billing_period;
                $isTrial = $moduleSubscription->is_trial;
            } else {
                if ($isTrial) {
                    $subscriptionEnd = now()->addDays(30);
                } else {
                    $subscriptionEnd = $billingPeriod === 'monthly' ? now()->addMonth() : now()->addYear();
                }
            }

            $unitPrice = $billingPeriod === 'monthly' ? $item->price_monthly : $item->price_yearly;
            $stripePriceId = $billingPeriod === 'monthly' ? $item->stripe_price_id_monthly : $item->stripe_price_id_yearly;

            $subscriptionItem = SubscriptionItem::create([
                'tenant_id' => $tenant->id,
                'item_type' => $item->item_type,
                'item_code' => $item->code,
                'item_name' => $item->name,
                'quantity' => 1,
                'unit_price' => $unitPrice,
                'billing_period' => $billingPeriod,
                'total_price' => $unitPrice,
                'subscription_start' => now(),
                'subscription_end' => $subscriptionEnd,
                'is_trial' => $isTrial,
                'status' => SubscriptionItem::STATUS_ACTIVE,
                'stripe_price_id' => $stripePriceId,
            ]);

            // Generate invoice automatically
            $invoiceService = app(InvoiceService::class);
            $invoice = $invoiceService->createInvoiceForSubscription($tenant, $subscriptionItem, $item);

            DB::commit();

            $periodText = $billingPeriod === 'monthly' ? 'monatlich' : 'jährlich';
            $message = "Successfully subscribed to {$item->name} ({$periodText}).";
            if ($isTrial) {
                $message .= ' Your 30-day trial has started.';
            } else {
                $message .= " Invoice {$invoice->invoice_number} has been created.";
            }

            Notification::make()
                ->success()
                ->title($isTrial ? 'Trial Started!' : 'Subscription Created!')
                ->body($message)
                ->send();

            // Refresh the page to update the display
            $this->redirect(static::getUrl());

        } catch (\Exception $e) {
            DB::rollBack();

            Notification::make()
                ->danger()
                ->title('Booking Failed')
                ->body('Error: '.$e->getMessage())
                ->send();
        }
    }

    public function increaseQuantity(string $itemCode, int $additionalUnits = 1, string $billingPeriod = 'yearly'): void
    {
        try {
            $tenant = current_tenant();
            $item = BillableItem::where('code', $itemCode)->firstOrFail();

            // Validate additionalUnits
            if ($additionalUnits < 1) {
                Notification::make()
                    ->warning()
                    ->title('Invalid Quantity')
                    ->body('Please select at least 1 additional unit.')
                    ->send();

                return;
            }

            // Get or check for existing subscription
            $subscription = SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('item_code', $itemCode)
                ->where('status', SubscriptionItem::STATUS_ACTIVE)
                ->first();

            DB::beginTransaction();

            if (! $subscription) {
                // No existing subscription - create a new one for the additional operating units
                // Get the module subscription to check trial status and end date
                $moduleSubscription = SubscriptionItem::where('tenant_id', $tenant->id)
                    ->where('item_code', $item->requires_module)
                    ->where('status', SubscriptionItem::STATUS_ACTIVE)
                    ->firstOrFail();

                // Use the billing period from parameter (allows user to choose different period)
                $unitPrice = $billingPeriod === 'monthly' ? $item->price_monthly : $item->price_yearly;
                $stripePriceId = $billingPeriod === 'monthly' ? $item->stripe_price_id_monthly : $item->stripe_price_id_yearly;

                $subscription = SubscriptionItem::create([
                    'tenant_id' => $tenant->id,
                    'item_type' => $item->item_type,
                    'item_code' => $item->code,
                    'item_name' => $item->name,
                    'quantity' => $additionalUnits,
                    'unit_price' => $unitPrice,
                    'billing_period' => $billingPeriod,
                    'total_price' => $unitPrice * $additionalUnits,
                    'subscription_start' => now(),
                    'subscription_end' => $moduleSubscription->subscription_end,
                    'is_trial' => $moduleSubscription->is_trial,
                    'status' => SubscriptionItem::STATUS_ACTIVE,
                    'stripe_price_id' => $stripePriceId,
                ]);

                // Generate invoice for the additional units
                if (! $subscription->is_trial) {
                    $invoiceService = app(InvoiceService::class);
                    $invoice = $invoiceService->createInvoiceForSubscription($tenant, $subscription, $item);
                }

                $totalUnits = 1 + $additionalUnits;
                $message = "Added {$additionalUnits} additional {$item->name}".($additionalUnits > 1 ? 's' : '').". Total: {$totalUnits} units (1 included + {$additionalUnits} additional).";
            } else {
                // Existing subscription - increase quantity
                // Check max quantity limit
                if ($item->max_quantity && ($subscription->quantity + $additionalUnits) > ($item->max_quantity - 1)) {
                    $remaining = ($item->max_quantity - 1) - $subscription->quantity;
                    Notification::make()
                        ->warning()
                        ->title('Maximum Reached')
                        ->body("You can only add {$remaining} more unit(s). Maximum quantity is {$item->max_quantity} for {$item->name}.")
                        ->send();
                    DB::rollBack();

                    return;
                }

                // Don't create invoice for trial subscriptions
                if (! $subscription->is_trial) {
                    // Generate prorated invoice for the additional quantity
                    $invoiceService = app(InvoiceService::class);
                    $invoice = $invoiceService->createInvoiceForQuantityIncrease($tenant, $subscription, $item, $additionalUnits);
                }

                // Update subscription quantity
                $subscription->quantity += $additionalUnits;
                $subscription->total_price = $subscription->unit_price * $subscription->quantity;
                $subscription->save();

                $totalUnits = 1 + $subscription->quantity; // 1 included + additional
                $message = "Increased quantity of {$item->name} by {$additionalUnits}. Total: {$totalUnits} units (1 included + {$subscription->quantity} additional).";
            }

            if (! $subscription->is_trial && isset($invoice)) {
                $message .= " Invoice {$invoice->invoice_number} has been created.";
            }

            DB::commit();

            Notification::make()
                ->success()
                ->title($subscription->wasRecentlyCreated ? 'Operating Unit Added' : 'Quantity Increased')
                ->body($message)
                ->send();

            $this->redirect(static::getUrl());

        } catch (\Exception $e) {
            DB::rollBack();

            Notification::make()
                ->danger()
                ->title('Failed')
                ->body('Error: '.$e->getMessage())
                ->send();
        }
    }

    public function cancelSubscription(string $itemCode, ?string $reason = null): void
    {
        try {
            $tenant = current_tenant();

            $subscription = SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('item_code', $itemCode)
                ->where('status', SubscriptionItem::STATUS_ACTIVE)
                ->firstOrFail();

            // Check if it's a module - if so, cancel all dependent features and operating units
            $item = BillableItem::where('code', $itemCode)->first();

            DB::beginTransaction();

            if ($item && $item->item_type === BillableItem::TYPE_MODULE) {
                // Cancel all features that depend on this module
                $dependentSubscriptions = SubscriptionItem::where('tenant_id', $tenant->id)
                    ->where('status', SubscriptionItem::STATUS_ACTIVE)
                    ->whereIn('item_type', [BillableItem::TYPE_FEATURE, BillableItem::TYPE_OPERATING_UNIT])
                    ->whereHas('billableItem', function ($query) use ($itemCode) {
                        $query->where('requires_module', $itemCode);
                    })
                    ->get();

                foreach ($dependentSubscriptions as $depSubscription) {
                    $depSubscription->requestCancellation('Module cancellation');
                }
            }

            // Request cancellation for the main subscription
            $subscription->requestCancellation($reason);

            DB::commit();

            $cancellationDate = $subscription->cancellation_date->format('d.m.Y');
            $message = "Kündigung erfolgreich. Die Subscription läuft bis zum Ende der bezahlten Laufzeit ({$cancellationDate}) und wird dann nicht automatisch verlängert.";

            if ($item && $item->item_type === BillableItem::TYPE_MODULE && isset($dependentSubscriptions) && $dependentSubscriptions->count() > 0) {
                $message .= ' Alle zugehörigen Features und Betriebsteile wurden ebenfalls gekündigt.';
            }

            Notification::make()
                ->success()
                ->title('Kündigung beantragt')
                ->body($message)
                ->send();

            $this->redirect(static::getUrl());

        } catch (\Exception $e) {
            DB::rollBack();

            Notification::make()
                ->danger()
                ->title('Kündigung fehlgeschlagen')
                ->body('Fehler: '.$e->getMessage())
                ->send();
        }
    }

    public function revertCancellation(string $itemCode): void
    {
        try {
            $tenant = current_tenant();

            $subscription = SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('item_code', $itemCode)
                ->where('status', SubscriptionItem::STATUS_ACTIVE)
                ->firstOrFail();

            if (! $subscription->isCancellationPending()) {
                throw new \Exception('Keine ausstehende Kündigung gefunden.');
            }

            $subscription->cancelCancellation();

            Notification::make()
                ->success()
                ->title('Kündigung zurückgezogen')
                ->body('Die Kündigung wurde erfolgreich zurückgezogen. Ihre Subscription läuft weiter.')
                ->send();

            $this->redirect(static::getUrl());

        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Fehler')
                ->body('Fehler: '.$e->getMessage())
                ->send();
        }
    }

    /**
     * Super-Delete: Permanently delete all tenant data for a module
     * Only available for cancelled/expired/deactivated subscriptions
     * Requires double confirmation
     */
    public function superDeleteModuleData(string $moduleCode): void
    {
        try {
            $tenant = current_tenant();
            $deletionService = app(TenantDataDeletionService::class);

            // Check if deletion is allowed
            if (! $deletionService->canDeleteModuleData($tenant, $moduleCode)) {
                Notification::make()
                    ->danger()
                    ->title('Löschung nicht möglich')
                    ->body('Daten können nur für gekündigte oder abgelaufene Subscriptions gelöscht werden.')
                    ->send();

                return;
            }

            // Perform the deletion
            $auditLog = $deletionService->deleteModuleData($tenant, $moduleCode);

            Notification::make()
                ->success()
                ->title('Daten erfolgreich gelöscht')
                ->body("Alle Daten für {$moduleCode} wurden unwiderruflich gelöscht. Sie erhalten in Kürze eine E-Mail mit dem vollständigen Audit-Log. Gelöschte Datensätze: {$auditLog['total_records_deleted']}")
                ->persistent()
                ->send();

            $this->redirect(static::getUrl());

        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Löschung fehlgeschlagen')
                ->body('Fehler: '.$e->getMessage())
                ->send();
        }
    }
}
