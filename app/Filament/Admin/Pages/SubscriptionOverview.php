<?php

namespace App\Filament\Admin\Pages;

use App\Models\CombinationDiscount;
use App\Models\SubscriptionItem;
use Filament\Pages\Page;

class SubscriptionOverview extends Page
{
    protected string $view = 'filament.admin.pages.subscription-overview';

    protected static ?int $navigationSort = 9;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-clipboard-document-list';
    }

    public static function getNavigationLabel(): string
    {
        return 'Meine Abos';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Administration';
    }

    public function getTitle(): string
    {
        return 'Meine Abonnements';
    }

    /**
     * Get subscription overview grouped by modules with their features and operating units
     */
    public function getSubscriptionOverview()
    {
        $tenant = current_tenant();
        $subscriptions = SubscriptionItem::where('tenant_id', $tenant->id)
            ->where('status', SubscriptionItem::STATUS_ACTIVE)
            ->with('billableItem')
            ->get();

        if ($subscriptions->isEmpty()) {
            return null;
        }

        $overview = [
            'modules' => [],
            'current_total' => 0,
            'next_total' => 0,
            'has_price_changes' => false,
            'bundle_discount' => null,
            'current_total_before_discount' => 0,
            'next_total_before_discount' => 0,
        ];

        // Check for applicable bundle discounts
        $subscribedModuleCodes = $subscriptions->where('billableItem.item_type', 'module')
            ->pluck('billableItem.code')
            ->filter()
            ->toArray();

        $applicableDiscount = CombinationDiscount::with('modules')
            ->where('is_active', true)
            ->get()
            ->first(function ($discount) use ($subscribedModuleCodes) {
                $requiredCodes = $discount->modules->pluck('code')->toArray();
                sort($requiredCodes);
                sort($subscribedModuleCodes);

                // Check if tenant has ALL modules of this bundle
                return empty(array_diff($requiredCodes, $subscribedModuleCodes));
            });

        // Group by modules
        $moduleSubscriptions = $subscriptions->where('billableItem.item_type', 'module');

        foreach ($moduleSubscriptions as $moduleSub) {
            $module = $moduleSub->billableItem;
            if (! $module) {
                continue;
            }

            // Calculate module price
            $moduleCurrentPrice = $moduleSub->billing_period === 'monthly'
                ? $module->price_monthly
                : $module->price_yearly;

            // Check for price changes that will be effective before or at next renewal
            $nextRenewalDate = $moduleSub->subscription_end->copy()->addDay(); // Next day after current period ends
            $priceChange = \App\Models\PriceChange::where('billable_item_code', $module->code)
                ->where('status', 'scheduled')
                ->where('effective_date', '<=', $nextRenewalDate->copy()->addYear()) // Within next renewal period
                ->orderBy('effective_date', 'asc')
                ->first();

            $moduleNextPrice = $moduleCurrentPrice;
            $moduleHasPriceChange = false;

            if ($priceChange) {
                $moduleNextPrice = $moduleSub->billing_period === 'monthly'
                    ? $priceChange->new_price_monthly
                    : $priceChange->new_price_yearly;
                $moduleHasPriceChange = true;
                $overview['has_price_changes'] = true;
            }

            // Get features for this module
            $features = [];
            $featureSubscriptions = $subscriptions->filter(function ($sub) use ($module) {
                return $sub->billableItem &&
                       $sub->billableItem->item_type === 'feature' &&
                       $sub->billableItem->requires_module === $module->code;
            });

            foreach ($featureSubscriptions as $featureSub) {
                $feature = $featureSub->billableItem;
                $featureCurrentPrice = $featureSub->billing_period === 'monthly'
                    ? $feature->price_monthly
                    : $feature->price_yearly;

                // Check for feature price changes
                $featurePriceChange = \App\Models\PriceChange::where('billable_item_code', $feature->code)
                    ->where('status', 'scheduled')
                    ->where('effective_date', '<=', $nextRenewalDate->copy()->addYear())
                    ->orderBy('effective_date', 'asc')
                    ->first();

                $featureNextPrice = $featureCurrentPrice;
                $featureHasPriceChange = false;

                if ($featurePriceChange) {
                    $featureNextPrice = $featureSub->billing_period === 'monthly'
                        ? $featurePriceChange->new_price_monthly
                        : $featurePriceChange->new_price_yearly;
                    $featureHasPriceChange = true;
                    $overview['has_price_changes'] = true;
                }

                $features[] = [
                    'name' => $feature->name,
                    'billing_period' => $featureSub->billing_period,
                    'current_price' => $featureCurrentPrice,
                    'next_price' => $featureNextPrice,
                    'has_price_change' => $featureHasPriceChange,
                    'price_change_date' => $featurePriceChange ? $featurePriceChange->effective_date->format('d.m.Y') : null,
                    'price_change_reason' => $featurePriceChange ? $featurePriceChange->reason : null,
                    'subscription_end' => $featureSub->subscription_end->format('d.m.Y'),
                ];
            }

            // Get operating units for this module
            $operatingUnits = [];
            $ouSubscriptions = $subscriptions->filter(function ($sub) use ($module) {
                return $sub->billableItem &&
                       $sub->billableItem->item_type === 'operating_unit' &&
                       $sub->billableItem->requires_module === $module->code;
            });

            foreach ($ouSubscriptions as $ouSub) {
                $ou = $ouSub->billableItem;
                $ouCurrentPrice = $ouSub->billing_period === 'monthly'
                    ? $ou->price_monthly
                    : $ou->price_yearly;

                // Check for operating unit price changes
                $ouPriceChange = \App\Models\PriceChange::where('billable_item_code', $ou->code)
                    ->where('status', 'scheduled')
                    ->where('effective_date', '<=', $nextRenewalDate->copy()->addYear())
                    ->orderBy('effective_date', 'asc')
                    ->first();

                $ouNextPrice = $ouCurrentPrice;
                $ouHasPriceChange = false;

                if ($ouPriceChange) {
                    $ouNextPrice = $ouSub->billing_period === 'monthly'
                        ? $ouPriceChange->new_price_monthly
                        : $ouPriceChange->new_price_yearly;
                    $ouHasPriceChange = true;
                    $overview['has_price_changes'] = true;
                }

                $operatingUnits[] = [
                    'name' => $ou->name,
                    'quantity' => $ouSub->quantity,
                    'billing_period' => $ouSub->billing_period,
                    'current_price' => $ouCurrentPrice,
                    'current_total' => $ouCurrentPrice * $ouSub->quantity,
                    'next_price' => $ouNextPrice,
                    'next_total' => $ouNextPrice * $ouSub->quantity,
                    'has_price_change' => $ouHasPriceChange,
                    'price_change_date' => $ouPriceChange ? $ouPriceChange->effective_date->format('d.m.Y') : null,
                    'price_change_reason' => $ouPriceChange ? $ouPriceChange->reason : null,
                    'subscription_end' => $ouSub->subscription_end->format('d.m.Y'),
                ];
            }

            // Calculate totals for this module group
            $moduleCurrentTotal = $moduleCurrentPrice;
            $moduleNextTotal = $moduleNextPrice;

            foreach ($features as $f) {
                $moduleCurrentTotal += $f['current_price'];
                $moduleNextTotal += $f['next_price'];
            }

            foreach ($operatingUnits as $ou) {
                $moduleCurrentTotal += $ou['current_total'];
                $moduleNextTotal += $ou['next_total'];
            }

            $overview['modules'][] = [
                'name' => $module->name,
                'code' => $module->code,
                'billing_period' => $moduleSub->billing_period,
                'subscription_end' => $moduleSub->subscription_end->format('d.m.Y'),
                'current_price' => $moduleCurrentPrice,
                'next_price' => $moduleNextPrice,
                'has_price_change' => $moduleHasPriceChange,
                'price_change_date' => $priceChange ? $priceChange->effective_date->format('d.m.Y') : null,
                'price_change_reason' => $priceChange ? $priceChange->reason : null,
                'features' => $features,
                'operating_units' => $operatingUnits,
                'current_total' => $moduleCurrentTotal,
                'next_total' => $moduleNextTotal,
            ];

            $overview['current_total'] += $moduleCurrentTotal;
            $overview['next_total'] += $moduleNextTotal;
        }

        // Store totals before discount
        $overview['current_total_before_discount'] = $overview['current_total'];
        $overview['next_total_before_discount'] = $overview['next_total'];

        // Apply bundle discount if applicable
        if ($applicableDiscount) {
            $discountAmount = 0;
            $nextDiscountAmount = 0;

            if ($applicableDiscount->discount_type === 'percentage') {
                $discountAmount = $overview['current_total'] * ($applicableDiscount->discount_value / 100);
                $nextDiscountAmount = $overview['next_total'] * ($applicableDiscount->discount_value / 100);
            } else {
                // Fixed amount discount
                $discountAmount = $applicableDiscount->discount_value;
                $nextDiscountAmount = $applicableDiscount->discount_value;
            }

            $overview['current_total'] -= $discountAmount;
            $overview['next_total'] -= $nextDiscountAmount;

            $overview['bundle_discount'] = [
                'name' => $applicableDiscount->name,
                'description' => $applicableDiscount->description,
                'discount_type' => $applicableDiscount->discount_type,
                'discount_value' => $applicableDiscount->discount_value,
                'current_discount_amount' => $discountAmount,
                'next_discount_amount' => $nextDiscountAmount,
            ];
        }

        return $overview;
    }
}
