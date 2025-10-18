<x-filament-panels::page>
    @php
        $combinationDiscountsJson = json_encode($this->getCombinationDiscounts()->map(function($discount) {
            return [
                'id' => $discount->id,
                'name' => $discount->name,
                'discount_type' => $discount->discount_type,
                'discount_value' => (float) $discount->discount_value,
                'modules' => $discount->modules->map(fn($m) => ['code' => $m->code])->toArray()
            ];
        }));

        $modulesJson = json_encode($this->getModules()->where('is_subscribed', false)->mapWithKeys(function($m) {
            return [$m->code => [
                'monthly' => (float) $m->price_monthly,
                'yearly' => (float) $m->price_yearly,
                'name' => $m->name
            ]];
        }));

        $featuresJson = json_encode($this->getModules()->where('is_subscribed', false)->flatMap(function($m) {
            return $m->available_features->where('is_core_feature', false)->mapWithKeys(function($f) {
                return [$f->code => [
                    'monthly' => (float) $f->price_monthly,
                    'yearly' => (float) $f->price_yearly,
                    'name' => $f->name,
                    'module_code' => $f->requires_module
                ]];
            });
        }));
    @endphp

    <style>
        [x-cloak] { display: none !important; }
    </style>

    <div class="space-y-8"
         x-data="marketplaceData()"
         x-init="initMarketplace({{ $combinationDiscountsJson }}, {{ $modulesJson }}, {{ $featuresJson }})">
        {{-- Combination Discounts Section --}}
        @php
            $combinationDiscounts = $this->getCombinationDiscounts();
        @endphp

        @if($combinationDiscounts->count() > 0)
        <div>
            <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 8px; color: #1f2937;">🎁 Bundle-Angebote</h2>
            <p style="font-size: 14px; color: #6b7280; margin-bottom: 16px;">Sparen Sie beim Kauf mehrerer Module zusammen!</p>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 24px;">
                @foreach($combinationDiscounts as $discount)
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; padding: 20px; color: white; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                            <h3 style="font-size: 20px; font-weight: 700; margin: 0;">{{ $discount->name }}</h3>
                            <span style="background: rgba(255, 255, 255, 0.3); padding: 6px 12px; border-radius: 20px; font-size: 14px; font-weight: 600;">
                                @if($discount->discount_type === 'percentage')
                                    -{{ $discount->discount_value }}%
                                @else
                                    -€{{ number_format($discount->discount_value, 2) }}
                                @endif
                            </span>
                        </div>
                        @if($discount->description)
                            <p style="font-size: 14px; opacity: 0.9; margin-bottom: 16px;">{{ $discount->description }}</p>
                        @endif
                        <div style="border-top: 1px solid rgba(255, 255, 255, 0.3); padding-top: 12px;">
                            <p style="font-size: 12px; opacity: 0.8; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">Enthaltene Module:</p>
                            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                @foreach($discount->modules as $module)
                                    <span style="background: rgba(255, 255, 255, 0.2); padding: 4px 12px; border-radius: 12px; font-size: 13px;">
                                        {{ $module->name }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                        @if($discount->valid_from || $discount->valid_until)
                            <div style="margin-top: 12px; font-size: 12px; opacity: 0.8;">
                                ⏱️ Gültig:
                                @if($discount->valid_from)
                                    ab {{ $discount->valid_from->format('d.m.Y') }}
                                @endif
                                @if($discount->valid_until)
                                    bis {{ $discount->valid_until->format('d.m.Y') }}
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Modules Section --}}
        @php
            $modules = $this->getModules();
            $availableModules = $modules->where('is_subscribed', false);
        @endphp

        @if($modules->count() > 0)
        <div>
            <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 16px; color: #1f2937;">Module</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 24px;">
                @foreach($modules as $item)
                    @if($item->is_subscribed)
                        @include('filament.admin.components.marketplace-module-subscribed-card', ['item' => $item])
                    @elseif($item->subscription && in_array($item->subscription->status, ['expired', 'cancelled', 'read_only', 'deactivated']))
                        @include('filament.admin.components.marketplace-module-expired-card', ['item' => $item])
                    @else
                        {{-- Simplified module card with checkbox --}}
                        <div style="background: white; border: 2px solid #e5e7eb; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1);"
                             :style="selectedModules.includes('{{ $item->code }}') ? 'border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);' : ''">
                            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; color: white;">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                    <span style="background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600;">MODULE</span>
                                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; background: rgba(255,255,255,0.2); padding: 8px 12px; border-radius: 8px;">
                                        <input type="checkbox"
                                               :checked="selectedModules.includes('{{ $item->code }}')"
                                               @click="toggleModule('{{ $item->code }}')"
                                               style="width: 20px; height: 20px; cursor: pointer;">
                                        <span style="font-size: 13px; font-weight: 600;">Auswählen</span>
                                    </label>
                                </div>
                                <h3 style="font-size: 24px; font-weight: 700; margin: 0 0 8px 0;">{{ $item->name }}</h3>
                                @if($item->description)
                                    <p style="font-size: 14px; opacity: 0.9; margin: 0;">{{ $item->description }}</p>
                                @endif
                            </div>
                            <div style="padding: 20px;">
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px;">
                                    <div style="text-align: center;">
                                        <div style="font-size: 11px; color: #6b7280; margin-bottom: 4px;">MONATLICH</div>
                                        <div style="font-size: 24px; font-weight: 700; color: #1f2937;">€{{ number_format($item->price_monthly, 0) }}</div>
                                        <div style="font-size: 11px; color: #9ca3af;">/Monat</div>
                                    </div>
                                    <div style="text-align: center; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 8px; padding: 12px; color: white;">
                                        <div style="font-size: 11px; opacity: 0.9; margin-bottom: 4px;">JÄHRLICH</div>
                                        <div style="font-size: 24px; font-weight: 700;">€{{ number_format($item->price_yearly, 0) }}</div>
                                        <div style="font-size: 11px; opacity: 0.8;">BEST VALUE!</div>
                                    </div>
                                </div>
                                @if($item->available_features && $item->available_features->count() > 0)
                                    {{-- Core Features (included) --}}
                                    @if($item->available_features->where('is_core_feature', true)->count() > 0)
                                        <div style="font-size: 12px; color: #6b7280; margin-top: 12px;">
                                            <strong>✅ Enthaltene Features:</strong>
                                            <ul style="margin: 8px 0 0 20px; padding: 0;">
                                                @foreach($item->available_features->where('is_core_feature', true) as $feature)
                                                    <li style="margin: 4px 0;">{{ $feature->name }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    {{-- Additional Features (selectable) --}}
                                    @if($item->available_features->where('is_core_feature', false)->count() > 0)
                                        <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #e5e7eb;">
                                            <strong style="font-size: 12px; color: #1f2937;">🎯 Zusatz-Features (optional):</strong>
                                            <div style="margin-top: 8px;">
                                                @foreach($item->available_features->where('is_core_feature', false) as $feature)
                                                    <label :style="!isFeatureSelectable('{{ $feature->code }}') ? 'opacity: 0.5; cursor: not-allowed;' : ''"
                                                           style="display: flex; align-items: start; gap: 8px; padding: 8px; border-radius: 6px; cursor: pointer; transition: all 0.2s;"
                                                           onmouseover="if(this.style.cursor !== 'not-allowed') this.style.background='#f9fafb'"
                                                           onmouseout="this.style.background='transparent'">
                                                        <input type="checkbox"
                                                               x-model="selectedFeatures"
                                                               value="{{ $feature->code }}"
                                                               :disabled="!isFeatureSelectable('{{ $feature->code }}')"
                                                               style="width: 18px; height: 18px; margin-top: 2px; cursor: pointer;">
                                                        <div style="flex: 1;">
                                                            <div style="font-size: 13px; font-weight: 600; color: #1f2937;">{{ $feature->name }}</div>
                                                            @if($feature->description)
                                                                <div style="font-size: 11px; color: #6b7280; margin-top: 2px;">{{ $feature->description }}</div>
                                                            @endif
                                                            <div style="font-size: 12px; color: #059669; font-weight: 600; margin-top: 4px;">
                                                                €{{ number_format($feature->price_monthly, 0) }}/Mo · €{{ number_format($feature->price_yearly, 0) }}/Jahr
                                                            </div>
                                                            <div x-show="!isFeatureSelectable('{{ $feature->code }}')" style="font-size: 11px; color: #dc2626; margin-top: 4px;">
                                                                ⚠️ Modul muss zuerst ausgewählt werden
                                                            </div>
                                                        </div>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- Checkout Section --}}
            <div style="background: white; border: 3px solid #3b82f6; border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); margin-top: 32px;">
                <h3 style="font-size: 20px; font-weight: 700; color: #1f2937; margin: 0 0 16px 0;">📋 Ihre Auswahl</h3>

                {{-- Billing Period Toggle --}}
                <div style="display: flex; gap: 12px; margin-bottom: 20px;">
                    <button @click="billingPeriod = 'monthly'"
                            :style="billingPeriod === 'monthly' ? 'background: #3b82f6; color: white;' : 'background: #f3f4f6; color: #6b7280;'"
                            style="flex: 1; padding: 12px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">
                        Monatlich
                    </button>
                    <button @click="billingPeriod = 'yearly'"
                            :style="billingPeriod === 'yearly' ? 'background: #10b981; color: white;' : 'background: #f3f4f6; color: #6b7280;'"
                            style="flex: 1; padding: 12px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">
                        Jährlich (Best Value!)
                    </button>
                </div>

                {{-- Price Breakdown --}}
                <div style="background: #f9fafb; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
                    {{-- Modules with their features grouped --}}
                    <template x-for="moduleCode in selectedModules" :key="moduleCode">
                        <div style="margin-bottom: 12px;">
                            {{-- Module --}}
                            <div style="display: flex; justify-content: space-between; margin-bottom: 4px; font-size: 14px;">
                                <span style="color: #1f2937; font-weight: 600;">
                                    📦 <span x-text="getModule(moduleCode).name"></span>
                                </span>
                                <span style="font-weight: 600; color: #1f2937;">
                                    €<span x-text="(billingPeriod === 'monthly' ? getModule(moduleCode).monthly : getModule(moduleCode).yearly).toFixed(0)"></span>
                                    <span style="font-size: 12px; font-weight: 400; color: #6b7280;" x-text="billingPeriod === 'monthly' ? '/Mo' : '/Jahr'"></span>
                                </span>
                            </div>

                            {{-- Features for this module --}}
                            <template x-for="featureCode in getFeaturesForModule(moduleCode)" :key="featureCode">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 4px; padding-left: 20px; font-size: 13px;">
                                    <span style="color: #6b7280;">
                                        ↳ 🎯 <span x-text="getFeature(featureCode).name"></span>
                                    </span>
                                    <span style="font-weight: 600; color: #6b7280;">
                                        €<span x-text="(billingPeriod === 'monthly' ? getFeature(featureCode).monthly : getFeature(featureCode).yearly).toFixed(0)"></span>
                                        <span style="font-size: 11px; font-weight: 400;" x-text="billingPeriod === 'monthly' ? '/Mo' : '/Jahr'"></span>
                                    </span>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Show message if nothing selected --}}
                    <template x-if="selectedModules.length === 0">
                        <div style="text-align: center; color: #9ca3af; font-size: 14px; padding: 16px;">
                            Wählen Sie Module und Features aus, um den Preis zu sehen
                        </div>
                    </template>

                    <template x-if="discount">
                        <div style="border-top: 1px solid #e5e7eb; margin-top: 12px; padding-top: 12px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; color: #10b981;">
                                <span>
                                    🎉 Bundle-Rabatt: <span x-text="discount.name"></span>
                                    <span x-show="discount.discount_type === 'percentage'" x-text="'(-' + discount.discount_value + '%)'"></span>
                                </span>
                                <span style="font-weight: 600;">
                                    -€<span x-text="discount.calculatedAmount.toFixed(2)"></span>
                                </span>
                            </div>
                        </div>
                    </template>

                    <div style="border-top: 2px solid #1f2937; margin-top: 12px; padding-top: 12px; display: flex; justify-content: space-between; font-size: 18px; font-weight: 700; color: #1f2937;">
                        <span>Gesamtpreis</span>
                        <span>
                            €<span x-text="finalPrice.toFixed(2)"></span>
                            <span style="font-size: 14px; font-weight: 400; color: #6b7280;" x-text="billingPeriod === 'monthly' ? '/Monat' : '/Jahr'"></span>
                        </span>
                    </div>
                </div>

                {{-- Subscribe Button --}}
                <button
                    @click="bookItems()"
                    :disabled="selectedModules.length === 0"
                    :style="selectedModules.length === 0 ? 'opacity: 0.5; cursor: not-allowed;' : ''"
                    style="width: 100%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 18px 24px; border: none; border-radius: 12px; font-weight: 700; font-size: 18px; cursor: pointer; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);">
                    <span x-show="selectedModules.length === 0">Bitte wählen Sie Module aus</span>
                    <span x-show="selectedModules.length > 0">
                        🎉 Jetzt abonnieren
                        (<span x-text="selectedModules.length + selectedFeatures.length"></span>
                        <span x-text="(selectedModules.length + selectedFeatures.length) === 1 ? 'Item' : 'Items'"></span>)
                    </span>
                </button>
            </div>
        </div>
        @endif

        @if($modules->count() === 0)
        <div class="text-center py-12">
            <div class="text-gray-400 text-lg">
                No items available in the marketplace at the moment.
            </div>
        </div>
        @endif
    </div>

    <script>
        function marketplaceData() {
            return {
                selectedModules: [],
                selectedFeatures: [],
                billingPeriod: 'yearly',
                discounts: [],
                modules: {},
                features: {},

                initMarketplace(discountsData, modulesData, featuresData) {
                    this.discounts = discountsData || [];
                    this.modules = modulesData || {};
                    this.features = featuresData || {};
                },

                get totalPrice() {
                    let total = 0;

                    // Add module prices
                    this.selectedModules.forEach(code => {
                        const module = this.getModule(code);
                        if (module) {
                            total += this.billingPeriod === 'monthly' ? module.monthly : module.yearly;
                        }
                    });

                    // Add feature prices
                    this.selectedFeatures.forEach(code => {
                        const feature = this.getFeature(code);
                        if (feature) {
                            total += this.billingPeriod === 'monthly' ? feature.monthly : feature.yearly;
                        }
                    });

                    return total;
                },

                get discount() {
                    if (this.selectedModules.length < 2) return null;
                    let bestDiscount = null;
                    let bestAmount = 0;

                    this.discounts.forEach(discount => {
                        const requiredModules = discount.modules.map(m => m.code);
                        const hasAllModules = requiredModules.every(code => this.selectedModules.includes(code));

                        if (hasAllModules) {
                            let amount = 0;
                            if (discount.discount_type === 'percentage') {
                                amount = this.totalPrice * (discount.discount_value / 100);
                            } else {
                                amount = parseFloat(discount.discount_value);
                            }

                            if (amount > bestAmount) {
                                bestAmount = amount;
                                bestDiscount = {
                                    ...discount,
                                    calculatedAmount: amount
                                };
                            }
                        }
                    });

                    return bestDiscount;
                },

                get finalPrice() {
                    let price = this.totalPrice;
                    if (this.discount) {
                        price -= this.discount.calculatedAmount;
                    }
                    return Math.max(0, price);
                },

                getModule(code) {
                    return this.modules[code];
                },

                getFeature(code) {
                    return this.features[code];
                },

                toggleModule(code) {
                    const index = this.selectedModules.indexOf(code);
                    if (index > -1) {
                        // Removing module - also remove all its features
                        this.selectedModules.splice(index, 1);
                        this.deselectFeaturesForModule(code);
                    } else {
                        this.selectedModules.push(code);
                    }
                },

                deselectFeaturesForModule(moduleCode) {
                    // Find all features that belong to this module and deselect them
                    const featuresToRemove = [];
                    this.selectedFeatures.forEach(featureCode => {
                        const feature = this.getFeature(featureCode);
                        if (feature && feature.module_code === moduleCode) {
                            featuresToRemove.push(featureCode);
                        }
                    });

                    featuresToRemove.forEach(code => {
                        const idx = this.selectedFeatures.indexOf(code);
                        if (idx > -1) {
                            this.selectedFeatures.splice(idx, 1);
                        }
                    });
                },

                isFeatureSelectable(featureCode) {
                    const feature = this.getFeature(featureCode);
                    if (!feature) return false;
                    return this.selectedModules.includes(feature.module_code);
                },

                getFeaturesForModule(moduleCode) {
                    return this.selectedFeatures.filter(featureCode => {
                        const feature = this.getFeature(featureCode);
                        return feature && feature.module_code === moduleCode;
                    });
                },

                bookItems() {
                    if (this.selectedModules.length === 0) {
                        return;
                    }

                    // If only modules selected (no features), use bookMultipleModules
                    if (this.selectedFeatures.length === 0) {
                        this.$wire.bookMultipleModules(this.selectedModules, this.billingPeriod, false);
                    } else {
                        // For now, book each module with its features separately
                        // You might want to create a new backend method to handle multiple modules with features
                        this.selectedModules.forEach(moduleCode => {
                            const modulFeatures = this.getFeaturesForModule(moduleCode);
                            this.$wire.bookModuleWithFeatures(moduleCode, modulFeatures, 1, false, this.billingPeriod);
                        });
                    }
                }
            };
        }
    </script>
</x-filament-panels::page>
