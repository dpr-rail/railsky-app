@php
    $savings = ($item->price_monthly * 12) - $item->price_yearly;
    $savingsPercent = $savings > 0 ? round(($savings / ($item->price_monthly * 12)) * 100) : 0;

    // Check if this module has operating units
    $hasOperatingUnits = \App\Models\BillableItem::where('item_type', \App\Models\BillableItem::TYPE_OPERATING_UNIT)
        ->where('requires_module', $item->code)
        ->where('is_active', true)
        ->exists();

    $operatingUnit = null;
    if ($hasOperatingUnits) {
        $operatingUnit = \App\Models\BillableItem::where('item_type', \App\Models\BillableItem::TYPE_OPERATING_UNIT)
            ->where('requires_module', $item->code)
            ->where('is_active', true)
            ->first();
    }

    // Debug logging
    \Log::info('Marketplace Module Card Debug', [
        'module_code' => $item->code,
        'module_name' => $item->name,
        'is_subscribed' => $item->is_subscribed ?? 'NOT SET',
        'has_operating_units' => $hasOperatingUnits,
        'operating_unit_code' => $operatingUnit ? $operatingUnit->code : 'NULL',
        'will_show_operating_units' => ($operatingUnit && !$item->is_subscribed),
    ]);
@endphp

<div x-data="{
    selectedFeatures: [],
    operatingUnits: 1,
    billingPeriod: 'yearly',
    baseMonthly: {{ $item->price_monthly }},
    baseYearly: {{ $item->price_yearly }},
    operatingUnitMonthly: {{ $operatingUnit ? $operatingUnit->price_monthly : 0 }},
    operatingUnitYearly: {{ $operatingUnit ? $operatingUnit->price_yearly : 0 }},
    get totalMonthly() {
        let total = this.baseMonthly;
        this.selectedFeatures.forEach(code => {
            const feature = this.getFeature(code);
            if (feature) total += feature.monthly;
        });
        // Add operating units (first one is included in base price, so only additional units count)
        if (this.operatingUnitMonthly > 0 && this.operatingUnits > 1) {
            total += this.operatingUnitMonthly * (this.operatingUnits - 1);
        }
        return total;
    },
    get totalYearly() {
        let total = this.baseYearly;
        this.selectedFeatures.forEach(code => {
            const feature = this.getFeature(code);
            if (feature) total += feature.yearly;
        });
        // Add operating units (first one is included in base price, so only additional units count)
        if (this.operatingUnitYearly > 0 && this.operatingUnits > 1) {
            total += this.operatingUnitYearly * (this.operatingUnits - 1);
        }
        return total;
    },
    get savings() {
        return (this.totalMonthly * 12) - this.totalYearly;
    },
    get savingsPercent() {
        return this.savings > 0 ? Math.round((this.savings / (this.totalMonthly * 12)) * 100) : 0;
    },
    getFeature(code) {
        const features = {
            @foreach($item->available_features as $feature)
            '{{ $feature->code }}': { monthly: {{ $feature->price_monthly }}, yearly: {{ $feature->price_yearly }} },
            @endforeach
        };
        return features[code];
    },
    toggleFeature(code) {
        const index = this.selectedFeatures.indexOf(code);
        if (index > -1) {
            this.selectedFeatures.splice(index, 1);
        } else {
            this.selectedFeatures.push(code);
        }
    }
}" style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">

    {{-- Header with gradient --}}
    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 24px; color: white;">
        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
            <span style="background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600; text-transform: uppercase;">
                MODULE
            </span>

            @if($item->is_subscribed)
                <span style="background: #10b981; padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600;">
                    ✓ ACTIVE
                </span>
            @endif
        </div>

        <h3 style="font-size: 24px; font-weight: 700; margin: 0 0 8px 0;">
            {{ $item->name }}
        </h3>

        @if($item->description)
            <p style="font-size: 14px; opacity: 0.9; margin: 0; line-height: 1.5;">
                {{ $item->description }}
            </p>
        @endif
    </div>

    {{-- Optional Features --}}
    @if($item->available_features && $item->available_features->count() > 0 && !$item->is_subscribed)
        <div style="padding: 20px 24px; background: #f0f9ff; border-bottom: 1px solid #e5e7eb;">
            <div style="font-size: 14px; font-weight: 700; color: #1e40af; margin-bottom: 12px;">
                📦 Optional Features (Select to add)
            </div>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                @foreach($item->available_features as $feature)
                    <label style="display: flex; align-items: center; gap: 12px; padding: 12px; background: white; border: 2px solid #e5e7eb; border-radius: 8px; cursor: pointer; transition: all 0.2s;"
                           :style="selectedFeatures.includes('{{ $feature->code }}') ? 'border-color: #3b82f6; background: #eff6ff;' : ''"
                           @click="toggleFeature('{{ $feature->code }}')">
                        <input type="checkbox"
                               :checked="selectedFeatures.includes('{{ $feature->code }}')"
                               style="width: 18px; height: 18px; cursor: pointer;"
                               @click.stop="toggleFeature('{{ $feature->code }}')">
                        <div style="flex: 1;">
                            <div style="font-weight: 600; color: #1f2937; font-size: 14px;">{{ $feature->name }}</div>
                            @if($feature->description)
                                <div style="font-size: 12px; color: #6b7280; margin-top: 2px;">{{ $feature->description }}</div>
                            @endif
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 12px; color: #6b7280;">+€<span x-text="billingPeriod === 'monthly' ? {{ $feature->price_monthly }} : {{ $feature->price_yearly }}"></span></div>
                            <div style="font-size: 10px; color: #9ca3af;" x-text="billingPeriod === 'monthly' ? '/month' : '/year'"></div>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Operating Units Selector --}}
    @if($operatingUnit && !$item->is_subscribed)
        <div style="padding: 20px 24px; background: #fef3c7; border-bottom: 1px solid #e5e7eb;">
            <div style="font-size: 14px; font-weight: 700; color: #92400e; margin-bottom: 12px;">
                🏢 Betriebsteile (Operating Units)
            </div>
            <div style="background: white; border: 2px solid #e5e7eb; border-radius: 8px; padding: 16px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <div style="flex: 1;">
                        <div style="font-weight: 600; color: #1f2937; font-size: 14px;">Number of Operating Units</div>
                        <div style="font-size: 12px; color: #6b7280; margin-top: 2px;">1 unit included in base price</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <button @click="if(operatingUnits > 1) operatingUnits--"
                                :disabled="operatingUnits <= 1"
                                style="width: 36px; height: 36px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 6px; font-size: 20px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center;"
                                :style="operatingUnits <= 1 ? 'opacity: 0.5; cursor: not-allowed;' : ''">
                            −
                        </button>
                        <input type="number"
                               x-model.number="operatingUnits"
                               min="1"
                               max="100"
                               style="width: 60px; height: 36px; text-align: center; border: 2px solid #3b82f6; border-radius: 6px; font-size: 18px; font-weight: 700; color: #1f2937;">
                        <button @click="if(operatingUnits < 100) operatingUnits++"
                                :disabled="operatingUnits >= 100"
                                style="width: 36px; height: 36px; background: #3b82f6; color: white; border: none; border-radius: 6px; font-size: 20px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center;"
                                :style="operatingUnits >= 100 ? 'opacity: 0.5; cursor: not-allowed;' : ''">
                            +
                        </button>
                    </div>
                </div>
                <div x-show="operatingUnits > 1" style="border-top: 1px solid #e5e7eb; padding-top: 12px; display: flex; justify-content: space-between; font-size: 13px;">
                    <span style="color: #6b7280;">Additional units (<span x-text="operatingUnits - 1"></span>):</span>
                    <span style="font-weight: 600; color: #1f2937;">+€<span x-text="billingPeriod === 'monthly' ? (operatingUnitMonthly * (operatingUnits - 1)).toFixed(0) : (operatingUnitYearly * (operatingUnits - 1)).toFixed(0)"></span><span style="font-size: 11px; font-weight: 400;" x-text="billingPeriod === 'monthly' ? '/month' : '/year'"></span></span>
                </div>
            </div>
        </div>
    @endif

    {{-- Pricing Cards --}}
    <div style="padding: 24px; background: #f9fafb;">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            {{-- Monthly --}}
            <div @click="billingPeriod = 'monthly'"
                 :style="billingPeriod === 'monthly' ? 'background: white; border: 3px solid #3b82f6;' : 'background: white; border: 2px solid #e5e7eb;'"
                 style="border-radius: 8px; padding: 20px; text-align: center; cursor: pointer; transition: all 0.2s;">
                <div style="font-size: 11px; font-weight: 700; color: #6b7280; text-transform: uppercase; margin-bottom: 8px;">
                    Monthly
                </div>
                <div style="font-size: 32px; font-weight: 800; color: #1f2937; line-height: 1;">
                    €<span x-text="totalMonthly.toFixed(0)"></span>
                </div>
                <div style="font-size: 12px; color: #9ca3af; margin-top: 4px;">
                    €<span x-text="(totalMonthly * 12).toFixed(0)"></span>/year
                </div>
            </div>

            {{-- Yearly (Best Value) --}}
            <div @click="billingPeriod = 'yearly'"
                 :style="billingPeriod === 'yearly' ? 'background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: 3px solid #059669;' : 'background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: 2px solid #059669;'"
                 style="border-radius: 8px; padding: 20px; text-align: center; position: relative; cursor: pointer; transition: all 0.2s;">
                <div x-show="savings > 0" style="position: absolute; top: -10px; right: 10px; background: #ef4444; color: white; padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 700;">
                    SAVE <span x-text="savingsPercent"></span>%
                </div>
                <div style="font-size: 11px; font-weight: 700; color: rgba(255,255,255,0.9); text-transform: uppercase; margin-bottom: 8px;">
                    Yearly
                </div>
                <div style="font-size: 32px; font-weight: 800; color: white; line-height: 1;">
                    €<span x-text="totalYearly.toFixed(0)"></span>
                </div>
                <div style="font-size: 12px; color: rgba(255,255,255,0.8); margin-top: 4px;">
                    Best Value!
                </div>
            </div>
        </div>

        {{-- Price Breakdown --}}
        <div x-show="selectedFeatures.length > 0 || operatingUnits > 1" style="margin-top: 16px; padding: 16px; background: white; border-radius: 8px; border: 1px solid #e5e7eb;">
            <div style="font-size: 12px; font-weight: 600; color: #6b7280; margin-bottom: 8px;">Price Breakdown:</div>
            <div style="display: flex; justify-content: space-between; font-size: 13px; color: #1f2937; margin-bottom: 4px;">
                <span>{{ $item->name }} (incl. 1 operating unit)</span>
                <span>€<span x-text="billingPeriod === 'monthly' ? baseMonthly : baseYearly"></span></span>
            </div>
            @foreach($item->available_features as $feature)
                <div x-show="selectedFeatures.includes('{{ $feature->code }}')" style="display: flex; justify-content: space-between; font-size: 13px; color: #6b7280; margin-bottom: 4px;">
                    <span>+ {{ $feature->name }}</span>
                    <span>€<span x-text="billingPeriod === 'monthly' ? {{ $feature->price_monthly }} : {{ $feature->price_yearly }}"></span></span>
                </div>
            @endforeach
            @if($operatingUnit)
                <div x-show="operatingUnits > 1" style="display: flex; justify-content: space-between; font-size: 13px; color: #6b7280; margin-bottom: 4px;">
                    <span>+ Additional operating units (<span x-text="operatingUnits - 1"></span>×)</span>
                    <span>€<span x-text="billingPeriod === 'monthly' ? (operatingUnitMonthly * (operatingUnits - 1)).toFixed(0) : (operatingUnitYearly * (operatingUnits - 1)).toFixed(0)"></span></span>
                </div>
            @endif
            <div style="border-top: 2px solid #e5e7eb; margin-top: 8px; padding-top: 8px; display: flex; justify-content: space-between; font-size: 15px; font-weight: 700; color: #1f2937;">
                <span>Total</span>
                <span>€<span x-text="billingPeriod === 'monthly' ? totalMonthly.toFixed(0) : totalYearly.toFixed(0)"></span><span style="font-size: 12px; font-weight: 400;" x-text="billingPeriod === 'monthly' ? '/month' : '/year'"></span></span>
            </div>
        </div>
    </div>

    {{-- Additional Info --}}
    @if($item->is_subscribed && $item->subscription)
        <div style="padding: 16px 24px; border-top: 1px solid #e5e7eb; background: #fef3c7;">
            <div style="font-size: 14px;">
                @if($item->subscription->is_trial)
                    <div style="background: #f59e0b; color: white; padding: 6px 12px; border-radius: 6px; display: inline-block; margin-bottom: 8px;">
                        🕐 Trial Period
                    </div>
                @endif
                <div style="display: flex; justify-content: space-between; padding: 4px 0;">
                    <span style="color: #6b7280;">Billing:</span>
                    <strong>{{ $item->subscription->billing_period === 'monthly' ? 'Monthly' : 'Yearly' }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 4px 0;">
                    <span style="color: #6b7280;">Expires:</span>
                    <strong>{{ $item->subscription->subscription_end->format('M d, Y') }}</strong>
                </div>
            </div>
        </div>
    @endif

    {{-- Action Buttons --}}
    <div style="padding: 24px; border-top: 1px solid #e5e7eb;">
        @if($item->is_subscribed)
            <div style="text-align: center; padding: 12px; background: #d1fae5; color: #065f46; border-radius: 8px; font-weight: 600;">
                ✓ Active Subscription
            </div>
        @else
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <button
                    @click="$wire.bookModuleWithFeatures('{{ $item->code }}', selectedFeatures, operatingUnits, false, billingPeriod)"
                    style="width: 100%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 16px 24px; border: none; border-radius: 8px; font-weight: 700; font-size: 18px; cursor: pointer; box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);"
                >
                    🎉 Subscribe <span x-text="billingPeriod === 'monthly' ? 'Monthly' : 'Yearly'"></span>
                </button>

                @if($item->trial_days > 0)
                    <button
                        @click="$wire.bookModuleWithFeatures('{{ $item->code }}', selectedFeatures, operatingUnits, true, 'monthly')"
                        style="width: 100%; background: transparent; color: #3b82f6; padding: 10px 24px; border: 2px solid #3b82f6; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer;"
                    >
                        🆓 Start {{ $item->trial_days }}-Day Free Trial
                    </button>
                @endif
            </div>
        @endif
    </div>
</div>
