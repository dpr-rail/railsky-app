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

        // Include features from BOTH subscribed and unsubscribed modules
        $featuresJson = json_encode($this->getModules()->flatMap(function($m) {
            return $m->available_features->where('is_core_feature', false)->mapWithKeys(function($f) {
                return [$f->code => [
                    'monthly' => (float) $f->price_monthly,
                    'yearly' => (float) $f->price_yearly,
                    'name' => $f->name,
                    'module_code' => $f->requires_module
                ]];
            });
        }));

        $operatingUnitsJson = json_encode($this->getModules()->where('is_subscribed', false)->flatMap(function($m) {
            return $m->operating_units->mapWithKeys(function($ou) {
                return [$ou->code => [
                    'monthly' => (float) $ou->price_monthly,
                    'yearly' => (float) $ou->price_yearly,
                    'name' => $ou->name,
                    'module_code' => $ou->requires_module
                ]];
            });
        }));

        // Subscribed modules with their operating units for "add to existing" checkout
        $subscribedModulesJson = json_encode($this->getModules()->where('is_subscribed', true)->mapWithKeys(function($m) {
            $operatingUnit = $m->operating_units->first();

            // Calculate remaining months until subscription end (rounded UP to full months)
            $subscriptionEnd = $m->subscription ? \Carbon\Carbon::parse($m->subscription->subscription_end) : null;
            $remainingMonths = $subscriptionEnd ? max(0, (int) ceil(now()->diffInMonths($subscriptionEnd, true))) : 0;
            $remainingDays = $subscriptionEnd ? max(0, (int) now()->diffInDays($subscriptionEnd, false)) : 0;

            return [$m->code => [
                'name' => $m->name,
                'subscription_end' => $subscriptionEnd ? $subscriptionEnd->format('Y-m-d') : null,
                'remaining_months' => $remainingMonths,
                'remaining_days' => $remainingDays,
                'operating_unit' => $operatingUnit ? [
                    'code' => $operatingUnit->code,
                    'name' => $operatingUnit->name,
                    'monthly' => (float) $operatingUnit->price_monthly,
                    'yearly' => (float) $operatingUnit->price_yearly,
                    'current_quantity' => $m->operating_unit_quantity ?? 1
                ] : null
            ]];
        }));

        // Find longest subscription end date among all subscribed modules for unified expiry
        $longestSubscriptionEnd = $this->getModules()->where('is_subscribed', true)
            ->filter(fn($m) => $m->subscription)
            ->map(fn($m) => \Carbon\Carbon::parse($m->subscription->subscription_end))
            ->max();

        $unifiedRemainingMonths = $longestSubscriptionEnd ? max(0, (int) ceil(now()->diffInMonths($longestSubscriptionEnd, true))) : 0;
        $unifiedSubscriptionEnd = $longestSubscriptionEnd ? $longestSubscriptionEnd->format('Y-m-d') : null;
    @endphp

    <style>
        [x-cloak] { display: none !important; }
    </style>

    {{-- Info Banner for Subscription Overview Link --}}
    <div style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border-radius: 12px; padding: 16px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
        <div>
            <div style="color: white; font-size: 16px; font-weight: 600; margin-bottom: 4px;">
                📊 Ihre aktiven Abonnements ansehen
            </div>
            <div style="color: rgba(255,255,255,0.8); font-size: 13px;">
                Detaillierte Übersicht Ihrer aktuellen Abos mit Preisänderungen und Verlängerungsinformationen
            </div>
        </div>
        <a href="{{ \App\Filament\Admin\Pages\SubscriptionOverview::getUrl() }}"
           style="background: white; color: #2563eb; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; white-space: nowrap;">
            Zu meinen Abos →
        </a>
    </div>

    <div class="space-y-8"
         x-data="marketplaceData()"
         x-init="initMarketplace({{ $combinationDiscountsJson }}, {{ $modulesJson }}, {{ $featuresJson }}, {{ $operatingUnitsJson }}, {{ $subscribedModulesJson }}, {{ $unifiedRemainingMonths }}, {{ json_encode($unifiedSubscriptionEnd) }})"
         @marketplace-update.window="forceUpdate++">
        {{-- Bundle Discounts - will be integrated into module section below --}}
        @php
            $combinationDiscounts = $this->getCombinationDiscounts();

            // Create a map of module codes to their bundle discounts
            $moduleToBundleMap = [];
            foreach ($combinationDiscounts as $discount) {
                $moduleCodes = $discount->modules->pluck('code')->toArray();
                sort($moduleCodes);
                $bundleKey = implode('|', $moduleCodes);
                $moduleToBundleMap[$bundleKey] = $discount;
            }
        @endphp

        {{-- Modules Section with Bundle Grouping --}}
        @php
            $modules = $this->getModules();
            $availableModules = $modules->where('is_subscribed', false);

            // Group modules by bundles
            $processedModules = [];
            $bundleGroups = [];

            foreach ($combinationDiscounts as $discount) {
                $bundleModuleCodes = $discount->modules->pluck('code')->toArray();
                $bundleModules = $modules->filter(function($m) use ($bundleModuleCodes) {
                    return in_array($m->code, $bundleModuleCodes);
                })->values();

                if ($bundleModules->count() > 0) {
                    $bundleGroups[] = [
                        'discount' => $discount,
                        'modules' => $bundleModules
                    ];
                    foreach ($bundleModuleCodes as $code) {
                        $processedModules[] = $code;
                    }
                }
            }

            // Remaining modules not in bundles
            $standaloneModules = $modules->filter(function($m) use ($processedModules) {
                return !in_array($m->code, $processedModules);
            });
        @endphp

        @if($modules->count() > 0)
        <div>
            <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 16px; color: #1f2937;">Module</h2>

            {{-- Bundle Groups --}}
            @foreach($bundleGroups as $group)
                <div style="border: 3px dashed #a855f7; border-radius: 16px; padding: 20px; margin-bottom: 24px; background: linear-gradient(135deg, rgba(168, 85, 247, 0.03) 0%, rgba(139, 92, 246, 0.05) 100%); position: relative;">
                    {{-- Bundle Badge --}}
                    <div style="position: absolute; top: -16px; left: 50%; transform: translateX(-50%); background: linear-gradient(135deg, #a855f7 0%, #8b5cf6 100%); color: white; padding: 8px 24px; border-radius: 20px; font-weight: 700; font-size: 16px; box-shadow: 0 4px 6px rgba(168, 85, 247, 0.3); display: flex; align-items: center; gap: 8px; z-index: 10;">
                        <span>🎁 {{ $group['discount']->name }}</span>
                        <span style="background: rgba(255,255,255,0.3); padding: 4px 12px; border-radius: 12px; font-size: 14px;">
                            @if($group['discount']->discount_type === 'percentage')
                                -{{ $group['discount']->discount_value }}%
                            @else
                                -€{{ number_format($group['discount']->discount_value, 0) }}
                            @endif
                        </span>
                    </div>

                    @if($group['discount']->description)
                        <div style="text-align: center; color: #7c3aed; font-size: 13px; margin-bottom: 16px; margin-top: 8px; font-weight: 600;">
                            {{ $group['discount']->description }}
                        </div>
                    @endif

                    @if($group['discount']->valid_from || $group['discount']->valid_until)
                        <div style="text-align: center; font-size: 12px; color: #9333ea; margin-bottom: 12px;">
                            ⏱️ Gültig:
                            @if($group['discount']->valid_from)
                                ab {{ $group['discount']->valid_from->format('d.m.Y') }}
                            @endif
                            @if($group['discount']->valid_until)
                                bis {{ $group['discount']->valid_until->format('d.m.Y') }}
                            @endif
                        </div>
                    @endif

                    {{-- Bundle Modules Grid --}}
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 20px;">
                        @foreach($group['modules'] as $item)
                            @if($item->is_subscribed)
                                @include('filament.admin.components.marketplace-module-subscribed-card', ['item' => $item])
                            @elseif($item->subscription && in_array($item->subscription->status, ['expired', 'cancelled', 'read_only', 'deactivated']))
                                @include('filament.admin.components.marketplace-module-expired-card', ['item' => $item])
                            @else
                                {{-- Module Card (unsubscribed) --}}
                                <div style="background: white; border: 2px solid #e5e7eb; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1);"
                                     :style="selectedModules.includes('{{ $item->code }}') ? 'border-color: #a855f7; box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.15);' : ''">
                                <div style="background: linear-gradient(135deg, #a855f7 0%, #8b5cf6 100%); padding: 20px; color: white;">
                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                        <span style="background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600;">BUNDLE MODULE</span>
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

                                    {{-- Operating Units Section --}}
                                    @php
                                        $operatingUnit = $item->operating_units && $item->operating_units->count() > 0
                                            ? $item->operating_units->first()
                                            : null;
                                    @endphp
                                    @if($operatingUnit)
                                        <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #e5e7eb;"
                                             x-data="{ localUnits: 1 }"
                                             x-init="$watch('localUnits', value => operatingUnits['{{ $item->code }}'] = value); operatingUnits['{{ $item->code }}'] = 1">
                                            <strong style="font-size: 12px; color: #1f2937;">🏢 Betriebsteile / Operating Units:</strong>
                                            <div style="background: #fef3c7; border-radius: 8px; padding: 16px; margin-top: 8px;">
                                                <div style="font-size: 13px; color: #92400e; margin-bottom: 12px;">
                                                    <strong>{{ $operatingUnit->name }}</strong>
                                                </div>
                                                <div style="font-size: 12px; color: #6b7280; margin-bottom: 12px;">
                                                    1 Betriebsteil im Basispreis enthalten
                                                </div>

                                                {{-- Quantity Selector --}}
                                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                                    <div style="flex: 1;">
                                                        <div style="font-weight: 600; color: #1f2937; font-size: 13px;">Anzahl Betriebsteile</div>
                                                        <div style="font-size: 11px; color: #6b7280; margin-top: 2px;">
                                                            <span x-show="localUnits > 1" x-text="(localUnits - 1) + ' zusätzlich'"></span>
                                                            <span x-show="localUnits === 1">nur Basis (inklusive)</span>
                                                        </div>
                                                    </div>
                                                    <div style="display: flex; align-items: center; gap: 12px;">
                                                        <button @click="if(localUnits > 1) localUnits--"
                                                                :disabled="localUnits <= 1 || !selectedModules.includes('{{ $item->code }}')"
                                                                style="width: 32px; height: 32px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 6px; font-size: 18px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center;"
                                                                :style="(localUnits <= 1 || !selectedModules.includes('{{ $item->code }}')) ? 'opacity: 0.5; cursor: not-allowed;' : ''">
                                                            −
                                                        </button>
                                                        <input type="number"
                                                               x-model.number="localUnits"
                                                               :disabled="!selectedModules.includes('{{ $item->code }}')"
                                                               min="1"
                                                               max="100"
                                                               style="width: 60px; height: 32px; text-align: center; border: 2px solid #f59e0b; border-radius: 6px; font-size: 16px; font-weight: 700; color: #1f2937;">
                                                        <button @click="if(localUnits < 100) localUnits++"
                                                                :disabled="localUnits >= 100 || !selectedModules.includes('{{ $item->code }}')"
                                                                style="width: 32px; height: 32px; background: #f59e0b; color: white; border: none; border-radius: 6px; font-size: 18px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center;"
                                                                :style="(localUnits >= 100 || !selectedModules.includes('{{ $item->code }}')) ? 'opacity: 0.5; cursor: not-allowed;' : ''">
                                                            +
                                                        </button>
                                                    </div>
                                                </div>

                                                {{-- Price Info --}}
                                                <div style="border-top: 1px solid #e5e7eb; padding-top: 12px;">
                                                    <div style="font-size: 13px; font-weight: 600; color: #1f2937; margin-bottom: 4px;">
                                                        Preis pro zusätzlichem Betriebsteil:
                                                    </div>
                                                    <div style="font-size: 14px; font-weight: 700; color: #92400e;">
                                                        €{{ number_format($operatingUnit->price_monthly, 0) }}/Mo · €{{ number_format($operatingUnit->price_yearly, 0) }}/Jahr
                                                    </div>
                                                </div>

                                                <div x-show="!selectedModules.includes('{{ $item->code }}')" style="font-size: 11px; color: #dc2626; margin-top: 8px; text-align: center;">
                                                    ⚠️ Modul muss zuerst ausgewählt werden
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach

            {{-- Standalone Modules (not in bundles) --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 24px;">
                @foreach($standaloneModules as $item)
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

                                {{-- Operating Units Section --}}
                                @php
                                    $operatingUnit = $item->operating_units && $item->operating_units->count() > 0
                                        ? $item->operating_units->first()
                                        : null;
                                @endphp
                                @if($operatingUnit)
                                    <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #e5e7eb;"
                                         x-data="{ localUnits: 1 }"
                                         x-init="$watch('localUnits', value => operatingUnits['{{ $item->code }}'] = value); operatingUnits['{{ $item->code }}'] = 1">
                                        <strong style="font-size: 12px; color: #1f2937;">🏢 Betriebsteile / Operating Units:</strong>
                                        <div style="background: #fef3c7; border-radius: 8px; padding: 16px; margin-top: 8px;">
                                            <div style="font-size: 13px; color: #92400e; margin-bottom: 12px;">
                                                <strong>{{ $operatingUnit->name }}</strong>
                                            </div>
                                            <div style="font-size: 12px; color: #6b7280; margin-bottom: 12px;">
                                                1 Betriebsteil im Basispreis enthalten
                                            </div>

                                            {{-- Quantity Selector --}}
                                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                                <div style="flex: 1;">
                                                    <div style="font-weight: 600; color: #1f2937; font-size: 13px;">Anzahl Betriebsteile</div>
                                                    <div style="font-size: 11px; color: #6b7280; margin-top: 2px;">
                                                        <span x-show="localUnits > 1" x-text="(localUnits - 1) + ' zusätzlich'"></span>
                                                        <span x-show="localUnits === 1">nur Basis (inklusive)</span>
                                                    </div>
                                                </div>
                                                <div style="display: flex; align-items: center; gap: 12px;">
                                                    <button @click="if(localUnits > 1) localUnits--"
                                                            :disabled="localUnits <= 1 || !selectedModules.includes('{{ $item->code }}')"
                                                            style="width: 32px; height: 32px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 6px; font-size: 18px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center;"
                                                            :style="(localUnits <= 1 || !selectedModules.includes('{{ $item->code }}')) ? 'opacity: 0.5; cursor: not-allowed;' : ''">
                                                        −
                                                    </button>
                                                    <input type="number"
                                                           x-model.number="localUnits"
                                                           :disabled="!selectedModules.includes('{{ $item->code }}')"
                                                           min="1"
                                                           max="100"
                                                           style="width: 60px; height: 32px; text-align: center; border: 2px solid #f59e0b; border-radius: 6px; font-size: 16px; font-weight: 700; color: #1f2937;">
                                                    <button @click="if(localUnits < 100) localUnits++"
                                                            :disabled="localUnits >= 100 || !selectedModules.includes('{{ $item->code }}')"
                                                            style="width: 32px; height: 32px; background: #f59e0b; color: white; border: none; border-radius: 6px; font-size: 18px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center;"
                                                            :style="(localUnits >= 100 || !selectedModules.includes('{{ $item->code }}')) ? 'opacity: 0.5; cursor: not-allowed;' : ''">
                                                        +
                                                    </button>
                                                </div>
                                            </div>

                                            {{-- Price Info --}}
                                            <div style="border-top: 1px solid #e5e7eb; padding-top: 12px;">
                                                <div style="font-size: 13px; font-weight: 600; color: #1f2937; margin-bottom: 4px;">
                                                    Preis pro zusätzlichem Betriebsteil:
                                                </div>
                                                <div style="font-size: 14px; font-weight: 700; color: #92400e;">
                                                    €{{ number_format($operatingUnit->price_monthly, 0) }}/Mo · €{{ number_format($operatingUnit->price_yearly, 0) }}/Jahr
                                                </div>
                                            </div>

                                            <div x-show="!selectedModules.includes('{{ $item->code }}')" style="font-size: 11px; color: #dc2626; margin-top: 8px; text-align: center;">
                                                ⚠️ Modul muss zuerst ausgewählt werden
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- Combined Checkout Section --}}
            <div style="background: white; border: 3px solid #3b82f6; border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); margin-top: 32px;">
                <h3 style="font-size: 20px; font-weight: 700; color: #1f2937; margin: 0 0 16px 0;">📋 Ihre Auswahl</h3>

                {{-- Billing Period Toggle (unified for both new and existing) --}}
                <div style="display: flex; gap: 12px; margin-bottom: 20px;">
                    <button @click="billingPeriod = 'monthly'; subscribedBillingPeriod = 'monthly'"
                            :style="billingPeriod === 'monthly' ? 'background: #3b82f6; color: white;' : 'background: #f3f4f6; color: #6b7280;'"
                            style="flex: 1; padding: 12px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">
                        Monatlich
                    </button>
                    <button @click="billingPeriod = 'yearly'; subscribedBillingPeriod = 'yearly'"
                            :style="billingPeriod === 'yearly' ? 'background: #10b981; color: white;' : 'background: #f3f4f6; color: #6b7280;'"
                            style="flex: 1; padding: 12px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">
                        Jährlich (Best Value!)
                    </button>
                </div>

                {{-- Price Breakdown --}}
                <div style="background: #f9fafb; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
                    {{-- New Modules with their features and operating units --}}
                    <template x-for="moduleCode in selectedModules" :key="'new-' + moduleCode">
                        <div style="margin-bottom: 16px;"
                             x-data="{
                                 get module() {
                                     return getModule(moduleCode);
                                 },
                                 get moduleOptimalPrice() {
                                     const module = this.module;
                                     if (module) {
                                         return calculateOptimalPriceForNewModule(module.monthly, module.yearly);
                                     }
                                     return null;
                                 }
                             }">
                            {{-- Module --}}
                            <template x-if="module">
                                <div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px; font-size: 14px;">
                                        <span style="color: #1f2937; font-weight: 600;">
                                            📦 <span x-text="module.name"></span>
                                        </span>
                                        <span style="font-weight: 600; color: #1f2937;">
                                            €<span x-text="moduleOptimalPrice?.hasExistingSubscription ? moduleOptimalPrice.price.toFixed(0) : (billingPeriod === 'monthly' ? module.monthly : module.yearly).toFixed(0)"></span>
                                            <span style="font-size: 12px; font-weight: 400; color: #6b7280;" x-text="moduleOptimalPrice?.hasExistingSubscription ? '' : (billingPeriod === 'monthly' ? '/Mo' : '/Jahr')"></span>
                                        </span>
                                    </div>

                            {{-- Validity Notice for new module when existing subscriptions exist --}}
                            <div x-show="moduleOptimalPrice?.hasExistingSubscription" style="margin-bottom: 8px; background: #fef3c7; border-left: 3px solid #f59e0b; padding: 8px 12px; font-size: 11px; color: #92400e; border-radius: 4px;">
                                <div style="font-weight: 600; margin-bottom: 4px;">
                                    💡 <span x-text="moduleOptimalPrice?.isBetterDeal ? 'Empfehlung: Monatlich' : 'Automatisch: Jährlich'"></span>
                                </div>
                                <div style="margin-bottom: 2px;">
                                    <strong>Laufzeit wird vereinheitlicht bis:</strong>
                                    <span x-text="moduleOptimalPrice?.validUntil ? new Date(moduleOptimalPrice.validUntil).toLocaleDateString('de-DE') : 'N/A'"></span>
                                </div>
                                <div style="margin-bottom: 6px; color: #6b7280;">
                                    Restlaufzeit: <span x-text="moduleOptimalPrice?.remainingMonths"></span> Monate
                                </div>
                                <div x-show="moduleOptimalPrice?.isBetterDeal" style="margin-top: 4px; color: #065f46; font-weight: 600;">
                                    ✓ Sie sparen €<span x-text="moduleOptimalPrice?.savings.toFixed(0)"></span> gegenüber Jahrespreis
                                    (€<span x-text="moduleOptimalPrice?.monthlyTotal.toFixed(0)"></span> statt €<span x-text="moduleOptimalPrice?.yearlyTotal.toFixed(0)"></span>)
                                </div>
                                <div x-show="moduleOptimalPrice?.isBetterDeal" style="margin-top: 4px; font-size: 10px; color: #92400e; font-style: italic;">
                                    ℹ️ Nach Ablauf kann das Abo mit jährlicher Abrechnung fortgesetzt werden.
                                </div>
                                <div x-show="!moduleOptimalPrice?.isBetterDeal" style="margin-top: 4px;">
                                    Jahrespreis ist günstiger: €<span x-text="moduleOptimalPrice?.yearlyTotal.toFixed(0)"></span>
                                    vs. €<span x-text="moduleOptimalPrice?.monthlyTotal.toFixed(0)"></span> (monatlich × <span x-text="moduleOptimalPrice?.remainingMonths"></span> Monate)
                                </div>
                            </div>

                            {{-- Features for this module --}}
                            <template x-for="featureCode in getFeaturesForModule(moduleCode)" :key="featureCode">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 4px; padding-left: 20px; font-size: 13px;"
                                     x-data="{
                                         get feature() {
                                             return getFeature(featureCode);
                                         }
                                     }">
                                    <template x-if="feature">
                                        <div style="display: flex; justify-content: space-between; width: 100%;">
                                            <span style="color: #6b7280;">
                                                ↳ 🎯 <span x-text="feature.name"></span>
                                            </span>
                                            <span style="font-weight: 600; color: #6b7280;">
                                                €<span x-text="(() => {
                                                    if (feature && moduleOptimalPrice?.hasExistingSubscription) {
                                                        const optimal = calculateOptimalPriceForNewModule(feature.monthly, feature.yearly);
                                                        return optimal.price.toFixed(0);
                                                    }
                                                    return (billingPeriod === 'monthly' ? feature.monthly : feature.yearly).toFixed(0);
                                                })()"></span>
                                                <span style="font-size: 11px; font-weight: 400;" x-text="moduleOptimalPrice?.hasExistingSubscription ? '' : (billingPeriod === 'monthly' ? '/Mo' : '/Jahr')"></span>
                                            </span>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- Operating Units for new module --}}
                            <template x-if="(operatingUnits[moduleCode] || 1) > 1">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 4px; padding-left: 20px; font-size: 13px;">
                                    <span style="color: #f59e0b; font-weight: 600;">
                                        ↳ 🏢 <span x-text="getOperatingUnitForModule(moduleCode)?.name || 'Betriebsteile'"></span>
                                        (<span x-text="(operatingUnits[moduleCode] || 1) - 1"></span> zusätzlich)
                                    </span>
                                    <span style="font-weight: 600; color: #f59e0b;">
                                        €<span x-text="(() => {
                                            const qty = operatingUnits[moduleCode] || 1;
                                            if (qty > 1) {
                                                const ou = getOperatingUnitForModule(moduleCode);
                                                if (ou) {
                                                    const additionalUnits = qty - 1;
                                                    if (moduleOptimalPrice?.hasExistingSubscription) {
                                                        const optimal = calculateOptimalPriceForNewModule(ou.monthly, ou.yearly);
                                                        return (optimal.price * additionalUnits).toFixed(0);
                                                    }
                                                    const unitPrice = billingPeriod === 'monthly' ? ou.monthly : ou.yearly;
                                                    return (unitPrice * additionalUnits).toFixed(0);
                                                }
                                            }
                                            return '0';
                                        })()"></span>
                                        <span style="font-size: 11px; font-weight: 400;" x-text="moduleOptimalPrice?.hasExistingSubscription ? '' : (billingPeriod === 'monthly' ? '/Mo' : '/Jahr')"></span>
                                    </span>
                                </div>
                            </template>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Existing Subscriptions - Additional Operating Units --}}
                    <template x-for="(moduleData, moduleCode) in subscribedModules" :key="'existing-' + moduleCode + '-' + forceUpdate">
                        <template x-if="(forceUpdate >= 0) && (($store.marketplace?.subscribedOperatingUnits?.[moduleCode] || 0) > 0)">
                            <div x-init="console.log('🔍 Subscribed module card shown for:', moduleCode, 'qty:', $store.marketplace?.subscribedOperatingUnits?.[moduleCode])"
                                 style="margin-bottom: 16px;">
                            {{-- Module Name --}}
                            <div style="font-size: 14px; font-weight: 600; color: #1f2937; margin-bottom: 4px;">
                                📦 <span x-text="moduleData.name"></span> <span style="font-size: 11px; color: #6b7280;">(bereits abonniert)</span>
                            </div>

                            {{-- Operating Unit Line Item with Optimal Price --}}
                            <div x-data="{
                                get qty() {
                                    return $store.marketplace?.subscribedOperatingUnits?.[moduleCode] || 0;
                                },
                                get optimalPrice() {
                                    const quantity = this.qty;
                                    if (quantity > 0 && moduleData.operating_unit) {
                                        return calculateOptimalPrice(
                                            moduleCode,
                                            moduleData.operating_unit.monthly,
                                            moduleData.operating_unit.yearly,
                                            quantity
                                        );
                                    }
                                    return null;
                                }
                            }">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 4px; padding-left: 20px; font-size: 13px;">
                                    <span style="color: #f59e0b; font-weight: 600;">
                                        ↳ 🏢 <span x-text="moduleData.operating_unit?.name || 'Betriebsteile'"></span>
                                        (<span x-text="qty"></span> zusätzlich)
                                    </span>
                                    <span style="font-weight: 600; color: #f59e0b;">
                                        €<span x-text="optimalPrice?.price.toFixed(2) || '0.00'"></span>
                                    </span>
                                </div>

                                {{-- Validity Notice --}}
                                <div x-show="optimalPrice" style="padding-left: 20px; margin-top: 4px; background: #fef3c7; border-left: 3px solid #f59e0b; padding: 8px 12px; font-size: 11px; color: #92400e; border-radius: 4px;">
                                    <div style="font-weight: 600; margin-bottom: 4px;">
                                        💡 <span x-text="optimalPrice?.isBetterDeal ? 'Empfehlung: Monatlich' : 'Automatisch: Jährlich'"></span>
                                    </div>
                                    <div style="margin-bottom: 2px;">
                                        <strong>Core-Modul "<span x-text="moduleData.name"></span>" gültig bis:</strong>
                                        <span x-text="optimalPrice?.validUntil ? new Date(optimalPrice.validUntil).toLocaleDateString('de-DE') : 'N/A'"></span>
                                    </div>
                                    <div style="margin-bottom: 6px; color: #6b7280;">
                                        Restlaufzeit: <span x-text="optimalPrice?.remainingMonths"></span> Monate
                                    </div>
                                    <div x-show="optimalPrice?.isBetterDeal" style="margin-top: 4px; color: #065f46; font-weight: 600;">
                                        ✓ Sie sparen €<span x-text="optimalPrice?.savings.toFixed(0)"></span> gegenüber Jahrespreis
                                        (€<span x-text="optimalPrice?.monthlyTotal.toFixed(0)"></span> statt €<span x-text="optimalPrice?.yearlyTotal.toFixed(0)"></span>)
                                    </div>
                                    <div x-show="optimalPrice?.isBetterDeal" style="margin-top: 4px; font-size: 10px; color: #92400e; font-style: italic;">
                                        ℹ️ Nach Ablauf der aktuellen Laufzeit kann das Abo mit jährlicher Abrechnung fortgesetzt werden.
                                    </div>
                                    <div x-show="!optimalPrice?.isBetterDeal" style="margin-top: 4px;">
                                        Jahrespreis ist günstiger: €<span x-text="optimalPrice?.yearlyTotal.toFixed(0)"></span>
                                        vs. €<span x-text="optimalPrice?.monthlyTotal.toFixed(0)"></span> (monatlich × <span x-text="optimalPrice?.remainingMonths"></span> Monate)
                                    </div>
                                </div>
                            </div>
                            </div>
                        </template>
                    </template>

                    {{-- Subscribed Features (from already subscribed modules) --}}
                    <template x-for="[featureCode, moduleCode] in Object.entries($store.marketplace?.subscribedFeatures || {})" :key="'subscribed-feature-' + featureCode + '-' + forceUpdate">
                        <template x-if="forceUpdate >= 0">
                        <div x-data="{
                            get feature() {
                                return getFeature(featureCode);
                            },
                            get moduleData() {
                                return subscribedModules[moduleCode];
                            },
                            get optimalPrice() {
                                if (this.feature && moduleCode) {
                                    return calculateOptimalPrice(
                                        moduleCode,
                                        this.feature.monthly,
                                        this.feature.yearly,
                                        1
                                    );
                                }
                                return null;
                            }
                        }" style="margin-bottom: 16px;">
                            <template x-if="feature && moduleData">
                                <div>
                                    {{-- Module Name + Feature --}}
                                    <div style="font-size: 14px; font-weight: 600; color: #1f2937; margin-bottom: 4px;">
                                        📦 <span x-text="moduleData.name"></span> <span style="font-size: 11px; color: #6b7280;">(bereits abonniert)</span>
                                    </div>

                                    {{-- Feature Line Item --}}
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px; padding-left: 20px; font-size: 13px;">
                                        <span style="color: #7c3aed; font-weight: 600;">
                                            ↳ 🎯 <span x-text="feature.name"></span>
                                        </span>
                                        <span style="font-weight: 600; color: #7c3aed;">
                                            €<span x-text="optimalPrice?.price.toFixed(2) || '0.00'"></span>
                                        </span>
                                    </div>

                                    {{-- Validity Notice --}}
                                    <div x-show="optimalPrice" style="padding-left: 20px; margin-top: 4px; background: #fef3c7; border-left: 3px solid #f59e0b; padding: 8px 12px; font-size: 11px; color: #92400e; border-radius: 4px;">
                                        <div style="font-weight: 600; margin-bottom: 4px;">
                                            💡 <span x-text="optimalPrice?.isBetterDeal ? 'Empfehlung: Monatlich' : 'Automatisch: Jährlich'"></span>
                                        </div>
                                        <div style="margin-bottom: 2px;">
                                            <strong>Core-Modul "<span x-text="moduleData.name"></span>" gültig bis:</strong>
                                            <span x-text="optimalPrice?.validUntil ? new Date(optimalPrice.validUntil).toLocaleDateString('de-DE') : 'N/A'"></span>
                                        </div>
                                        <div style="margin-bottom: 6px; color: #6b7280;">
                                            Restlaufzeit: <span x-text="optimalPrice?.remainingMonths"></span> Monate
                                        </div>
                                        <div x-show="optimalPrice?.isBetterDeal" style="margin-top: 4px; color: #065f46; font-weight: 600;">
                                            ✓ Sie sparen €<span x-text="optimalPrice?.savings.toFixed(0)"></span> gegenüber Jahrespreis
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </template>
                        </div>
                    </template>

                    {{-- Show message if nothing selected --}}
                    <template x-if="selectedModules.length === 0 && selectedFeatures.length === 0 && !Object.values($store.marketplace?.subscribedOperatingUnits || {}).some(qty => qty > 0) && !Object.keys($store.marketplace?.subscribedFeatures || {}).length">
                        <div style="text-align: center; color: #9ca3af; font-size: 14px; padding: 16px;">
                            Wählen Sie Module, Features oder zusätzliche Betriebsteile aus
                        </div>
                    </template>

                    {{-- Discount (applies when combining new + existing modules) --}}
                    <template x-if="discount">
                        <div style="border-top: 1px solid #e5e7eb; margin-top: 12px; padding-top: 12px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; color: #10b981;">
                                <span>
                                    🎉 Bundle-Rabatt: <span x-text="discount.name"></span>
                                    <span x-show="discount.discount_type === 'percentage'" x-text="'(-' + discount.discount_value + '%)'"></span>
                                </span>
                                <span style="font-weight: 600;">
                                    -€<span x-text="discount.calculatedAmount.toFixed(0)"></span>
                                </span>
                            </div>
                        </div>
                    </template>

                    {{-- Total Price --}}
                    <div style="border-top: 2px solid #1f2937; margin-top: 12px; padding-top: 12px; display: flex; justify-content: space-between; font-size: 18px; font-weight: 700; color: #1f2937;">
                        <span>Gesamtpreis</span>
                        <span>
                            €<span x-text="finalPrice.toFixed(2)"></span>
                        </span>
                    </div>
                </div>

                {{-- Unified Action Button --}}
                <button
                    @click="bookAllItems()"
                    :disabled="selectedModules.length === 0 && !Object.values($store.marketplace?.subscribedOperatingUnits || {}).some(qty => qty > 0) && !Object.keys($store.marketplace?.subscribedFeatures || {}).length"
                    :style="(selectedModules.length === 0 && !Object.values($store.marketplace?.subscribedOperatingUnits || {}).some(qty => qty > 0) && !Object.keys($store.marketplace?.subscribedFeatures || {}).length) ? 'opacity: 0.5; cursor: not-allowed;' : ''"
                    style="width: 100%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 18px 24px; border: none; border-radius: 12px; font-weight: 700; font-size: 18px; cursor: pointer; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);">
                    <span x-show="selectedModules.length === 0 && !Object.values($store.marketplace?.subscribedOperatingUnits || {}).some(qty => qty > 0)">Bitte wählen Sie Items aus</span>
                    <span x-show="selectedModules.length > 0 || Object.values($store.marketplace?.subscribedOperatingUnits || {}).some(qty => qty > 0)">
                        🎉 Jetzt buchen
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
        // Global Alpine store for subscribed operating units and features
        document.addEventListener('alpine:init', () => {
            try {
                if (!Alpine.store('marketplace')) {
                    Alpine.store('marketplace', {
                        subscribedOperatingUnits: Alpine.reactive({}),
                        subscribedFeatures: Alpine.reactive({})
                    });
                    console.log('✓ Alpine marketplace store initialized with reactive subscribedOperatingUnits and subscribedFeatures');
                }
            } catch (error) {
                console.error('❌ Error initializing Alpine store:', error);
            }
        });

        function marketplaceData() {
            return {
                selectedModules: [],
                selectedFeatures: [],
                operatingUnits: {}, // { moduleCode: quantity } for new subscriptions
                billingPeriod: 'yearly',
                subscribedBillingPeriod: 'yearly',
                discounts: [],
                modules: {},
                features: {},
                operatingUnitsData: {},
                subscribedModules: {},
                unifiedRemainingMonths: 0,
                unifiedSubscriptionEnd: null,
                forceUpdate: 0, // Used to force reactivity

                // Proxy to Alpine store with error handling
                get subscribedOperatingUnits() {
                    try {
                        const store = Alpine.store('marketplace');
                        if (!store) {
                            console.warn('⚠️ Alpine store not yet initialized, returning empty object');
                            return {};
                        }
                        const units = store.subscribedOperatingUnits || {};
                        // Debug log
                        if (Object.keys(units).length > 0) {
                            console.log('📊 subscribedOperatingUnits getter called:', JSON.stringify(units));
                        }
                        return units;
                    } catch (error) {
                        console.error('❌ Error accessing Alpine store:', error);
                        return {};
                    }
                },

                get subscribedFeatures() {
                    try {
                        const store = Alpine.store('marketplace');
                        if (!store) {
                            return {};
                        }
                        return store.subscribedFeatures || {};
                    } catch (error) {
                        console.error('❌ Error accessing Alpine store:', error);
                        return {};
                    }
                },

                initMarketplace(discountsData, modulesData, featuresData, operatingUnitsData, subscribedModulesData, unifiedMonths, unifiedEnd) {
                    try {
                        this.discounts = discountsData || [];
                        this.modules = modulesData || {};
                        this.features = featuresData || {};
                        this.operatingUnitsData = operatingUnitsData || {};
                        this.subscribedModules = subscribedModulesData || {};
                        this.unifiedRemainingMonths = unifiedMonths || 0;
                        this.unifiedSubscriptionEnd = unifiedEnd || null;

                        console.log('✓ Marketplace data initialized successfully');
                        console.log('📋 Subscribed modules:', Object.keys(this.subscribedModules));

                        // Watch for store changes and force update
                        this.$watch('$store.marketplace.subscribedOperatingUnits', (value) => {
                            // Force Alpine to re-evaluate all reactive expressions
                            this.forceUpdate++;
                        });
                    } catch (error) {
                        console.error('❌ Error initializing marketplace data:', error);
                    }
                },

                get totalPrice() {
                    let total = 0;

                    // Add module prices (use optimal pricing if existing subscriptions exist)
                    this.selectedModules.forEach(code => {
                        const module = this.getModule(code);
                        if (module) {
                            if (this.unifiedRemainingMonths > 0) {
                                // Use optimal pricing based on existing subscription
                                const optimalPrice = this.calculateOptimalPriceForNewModule(module.monthly, module.yearly);
                                total += optimalPrice.price;
                            } else {
                                // No existing subscriptions, use selected billing period
                                total += this.billingPeriod === 'monthly' ? module.monthly : module.yearly;
                            }
                        }
                    });

                    // Add feature prices (use optimal pricing if existing subscriptions exist)
                    this.selectedFeatures.forEach(code => {
                        const feature = this.getFeature(code);
                        if (feature) {
                            if (this.unifiedRemainingMonths > 0) {
                                // Use optimal pricing based on existing subscription
                                const optimalPrice = this.calculateOptimalPriceForNewModule(feature.monthly, feature.yearly);
                                total += optimalPrice.price;
                            } else {
                                // No existing subscriptions, use selected billing period
                                total += this.billingPeriod === 'monthly' ? feature.monthly : feature.yearly;
                            }
                        }
                    });

                    // Add operating units prices (only additional units, first one is included)
                    this.selectedModules.forEach(moduleCode => {
                        const qty = this.operatingUnits[moduleCode] || 1;
                        if (qty > 1) {
                            const operatingUnit = this.getOperatingUnitForModule(moduleCode);
                            if (operatingUnit) {
                                const additionalUnits = qty - 1; // Subtract the 1 included unit
                                if (this.unifiedRemainingMonths > 0) {
                                    // Use optimal pricing based on existing subscription
                                    const optimalPrice = this.calculateOptimalPriceForNewModule(operatingUnit.monthly, operatingUnit.yearly);
                                    total += optimalPrice.price * additionalUnits;
                                } else {
                                    // No existing subscriptions, use selected billing period
                                    const unitPrice = this.billingPeriod === 'monthly' ? operatingUnit.monthly : operatingUnit.yearly;
                                    total += unitPrice * additionalUnits;
                                }
                            }
                        }
                    });

                    // Add subscribed operating units with optimal pricing (for discount calculation)
                    try {
                        const units = Alpine.store('marketplace')?.subscribedOperatingUnits || {};
                        Object.entries(units).forEach(([moduleCode, qty]) => {
                            if (qty > 0 && this.subscribedModules[moduleCode]?.operating_unit) {
                                const optimal = this.calculateOptimalPrice(
                                    moduleCode,
                                    this.subscribedModules[moduleCode].operating_unit.monthly,
                                    this.subscribedModules[moduleCode].operating_unit.yearly,
                                    qty
                                );
                                total += optimal.price;
                            }
                        });
                    } catch (error) {
                        console.error('❌ Error calculating subscribed operating units price:', error);
                    }

                    // Add subscribed features with optimal pricing (for discount calculation)
                    try {
                        const features = Alpine.store('marketplace')?.subscribedFeatures || {};
                        Object.entries(features).forEach(([featureCode, moduleCode]) => {
                            const feature = this.getFeature(featureCode);
                            if (feature && this.subscribedModules[moduleCode]) {
                                const optimal = this.calculateOptimalPrice(
                                    moduleCode,
                                    feature.monthly,
                                    feature.yearly,
                                    1
                                );
                                total += optimal.price;
                            }
                        });
                    } catch (error) {
                        console.error('❌ Error calculating subscribed features price:', error);
                    }

                    return total;
                },

                get discount() {
                    // Combine selected modules (new) with subscribed modules (existing)
                    const subscribedModuleCodes = Object.keys(this.subscribedModules);
                    const allModuleCodes = [...new Set([...this.selectedModules, ...subscribedModuleCodes])];

                    if (allModuleCodes.length < 2) return null;
                    let bestDiscount = null;
                    let bestAmount = 0;

                    this.discounts.forEach(discount => {
                        const requiredModules = discount.modules.map(m => m.code);
                        const hasAllModules = requiredModules.every(code => allModuleCodes.includes(code));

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
                    try {
                        return this.modules[code] || null;
                    } catch (error) {
                        console.error('❌ Error getting module:', code, error);
                        return null;
                    }
                },

                getFeature(code) {
                    try {
                        return this.features[code] || null;
                    } catch (error) {
                        console.error('❌ Error getting feature:', code, error);
                        return null;
                    }
                },

                getOperatingUnitForModule(moduleCode) {
                    try {
                        // Find the operating unit that belongs to this module
                        for (const [code, data] of Object.entries(this.operatingUnitsData)) {
                            if (data.module_code === moduleCode) {
                                return data;
                            }
                        }
                        return null;
                    } catch (error) {
                        console.error('❌ Error getting operating unit for module:', moduleCode, error);
                        return null;
                    }
                },

                // Calculate optimal price for NEW modules when there are existing subscriptions
                calculateOptimalPriceForNewModule(itemMonthly, itemYearly) {
                    // If there are no existing subscriptions, use yearly by default
                    if (!this.unifiedRemainingMonths || this.unifiedRemainingMonths === 0) {
                        return {
                            price: itemYearly,
                            period: 'yearly',
                            isBetterDeal: false,
                            validUntil: null,
                            remainingMonths: 0,
                            monthlyTotal: itemMonthly * 12,
                            yearlyTotal: itemYearly,
                            savings: 0,
                            hasExistingSubscription: false
                        };
                    }

                    const remainingMonths = this.unifiedRemainingMonths;
                    const monthlyTotal = itemMonthly * remainingMonths;
                    const yearlyTotal = itemYearly;

                    // Compare: monatlich × Restmonate vs. jährlich
                    const isBetterDeal = monthlyTotal < yearlyTotal;
                    const optimalPrice = isBetterDeal ? monthlyTotal : yearlyTotal;
                    const optimalPeriod = isBetterDeal ? 'monthly' : 'yearly';

                    return {
                        price: optimalPrice,
                        period: optimalPeriod,
                        isBetterDeal: isBetterDeal,
                        validUntil: this.unifiedSubscriptionEnd,
                        remainingMonths: remainingMonths,
                        monthlyTotal: monthlyTotal,
                        yearlyTotal: yearlyTotal,
                        savings: isBetterDeal ? (yearlyTotal - monthlyTotal) : 0,
                        hasExistingSubscription: true
                    };
                },

                // Calculate optimal price for subscribed module add-ons (Operating Units)
                calculateOptimalPrice(moduleCode, itemMonthly, itemYearly, quantity = 1) {
                    const moduleData = this.subscribedModules[moduleCode];
                    if (!moduleData || !moduleData.remaining_months) {
                        return {
                            price: itemYearly * quantity,
                            period: 'yearly',
                            isBetterDeal: false,
                            validUntil: null,
                            monthlyTotal: itemMonthly * quantity * 12,
                            yearlyTotal: itemYearly * quantity
                        };
                    }

                    const remainingMonths = moduleData.remaining_months;
                    const monthlyTotal = itemMonthly * quantity * remainingMonths;
                    const yearlyTotal = itemYearly * quantity;

                    // Compare: monatlich × Restmonate vs. jährlich
                    const isBetterDeal = monthlyTotal < yearlyTotal;
                    const optimalPrice = isBetterDeal ? monthlyTotal : yearlyTotal;
                    const optimalPeriod = isBetterDeal ? 'monthly' : 'yearly';

                    return {
                        price: optimalPrice,
                        period: optimalPeriod,
                        isBetterDeal: isBetterDeal,
                        validUntil: moduleData.subscription_end,
                        remainingMonths: remainingMonths,
                        remainingDays: moduleData.remaining_days,
                        monthlyTotal: monthlyTotal,
                        yearlyTotal: yearlyTotal,
                        savings: isBetterDeal ? (yearlyTotal - monthlyTotal) : 0
                    };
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

                bookAllItems() {
                    try {
                        // Book new modules with features and operating units
                        if (this.selectedModules.length > 0) {
                            this.selectedModules.forEach(moduleCode => {
                                try {
                                    const moduleFeatures = this.getFeaturesForModule(moduleCode);
                                    const operatingUnitsQty = this.operatingUnits[moduleCode] || 1;

                                    // Calculate optimal billing period for new module if existing subscriptions exist
                                    let billingPeriod = this.billingPeriod;
                                    if (this.unifiedRemainingMonths > 0) {
                                        const module = this.getModule(moduleCode);
                                        if (module) {
                                            const optimalPrice = this.calculateOptimalPriceForNewModule(module.monthly, module.yearly);
                                            billingPeriod = optimalPrice.period;
                                        }
                                    }

                                    this.$wire.bookModuleWithFeatures(moduleCode, moduleFeatures, operatingUnitsQty, false, billingPeriod);
                                } catch (error) {
                                    console.error('❌ Error booking module:', moduleCode, error);
                                }
                            });
                        }

                        // Add operating units to existing subscriptions with optimal pricing
                        const store = Alpine.store('marketplace');
                        if (store && store.subscribedOperatingUnits) {
                            const subscribedUnits = store.subscribedOperatingUnits;
                            console.log('🎯 Booking operating units:', JSON.stringify(subscribedUnits));

                            if (Object.values(subscribedUnits).some(qty => qty > 0)) {
                                Object.entries(subscribedUnits).forEach(([moduleCode, additionalQty]) => {
                                    try {
                                        if (additionalQty > 0 && this.subscribedModules[moduleCode]?.operating_unit) {
                                            const operatingUnitCode = this.subscribedModules[moduleCode].operating_unit.code;

                                            // Calculate optimal billing period
                                            const optimal = this.calculateOptimalPrice(
                                                moduleCode,
                                                this.subscribedModules[moduleCode].operating_unit.monthly,
                                                this.subscribedModules[moduleCode].operating_unit.yearly,
                                                additionalQty
                                            );

                                            console.log(`📦 Booking ${additionalQty}x ${operatingUnitCode} with ${optimal.period} billing`);

                                            // Use optimal period for backend
                                            this.$wire.increaseQuantity(operatingUnitCode, additionalQty, optimal.period);
                                        }
                                    } catch (error) {
                                        console.error('❌ Error adding operating units for module:', moduleCode, error);
                                    }
                                });

                                // Reset subscribed units after booking
                                console.log('🧹 Clearing subscribed operating units');
                                Alpine.store('marketplace').subscribedOperatingUnits = {};
                            }

                            // Book subscribed features
                            const subscribedFeatures = Alpine.store('marketplace')?.subscribedFeatures || {};
                            if (Object.keys(subscribedFeatures).length > 0) {
                                console.log('🎯 Booking subscribed features:', subscribedFeatures);

                                Object.entries(subscribedFeatures).forEach(([featureCode, moduleCode]) => {
                                    try {
                                        const feature = this.getFeature(featureCode);
                                        if (feature && this.subscribedModules[moduleCode]) {
                                            // Calculate optimal billing period
                                            const optimal = this.calculateOptimalPrice(
                                                moduleCode,
                                                feature.monthly,
                                                feature.yearly,
                                                1
                                            );

                                            console.log(`🎯 Booking feature ${featureCode} with ${optimal.period} billing`);

                                            // Use optimal period for backend
                                            this.$wire.bookItem(featureCode, false, optimal.period);
                                        }
                                    } catch (error) {
                                        console.error('❌ Error booking feature:', featureCode, error);
                                    }
                                });

                                // Reset subscribed features after booking
                                console.log('🧹 Clearing subscribed features');
                                Alpine.store('marketplace').subscribedFeatures = {};
                            }
                        }
                    } catch (error) {
                        console.error('❌ Error in bookAllItems:', error);
                    }
                }
            };
        }
    </script>
</x-filament-panels::page>
