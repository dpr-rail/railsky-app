@php
    // Get available features that are not yet subscribed
    $availableFeatures = $item->available_features->filter(function($feature) {
        return !$feature->is_subscribed;
    });

    // Check for operating units
    $operatingUnit = \App\Models\BillableItem::where('item_type', \App\Models\BillableItem::TYPE_OPERATING_UNIT)
        ->where('requires_module', $item->code)
        ->where('is_active', true)
        ->first();

    // Get current operating unit subscription
    $operatingUnitSubscription = null;
    $currentOperatingUnits = 1; // Base module includes 1 unit
    if ($operatingUnit) {
        $operatingUnitSubscription = \App\Models\SubscriptionItem::where('tenant_id', auth()->user()->tenant_id)
            ->where('item_code', $operatingUnit->code)
            ->where('status', \App\Models\SubscriptionItem::STATUS_ACTIVE)
            ->first();
        if ($operatingUnitSubscription) {
            $currentOperatingUnits = 1 + $operatingUnitSubscription->quantity; // Base + additional
        }
    }
@endphp

<div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
    {{-- Header with Active Status --}}
    <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 24px; color: white;">
        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
            <span style="background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600; text-transform: uppercase;">
                MODULE
            </span>
            <span style="background: rgba(255,255,255,0.3); padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600;">
                ✓ ACTIVE
            </span>
        </div>

        <h3 style="font-size: 24px; font-weight: 700; margin: 0 0 8px 0;">
            {{ $item->name }}
        </h3>

        @if($item->subscription)
            <div style="font-size: 13px; opacity: 0.9; margin-top: 12px; display: flex; flex-direction: column; gap: 4px;">
                <div style="display: flex; justify-content: space-between;">
                    <span>Billing:</span>
                    <strong>{{ $item->subscription->billing_period === 'monthly' ? 'Monthly' : 'Yearly' }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>Expires:</span>
                    <strong>{{ $item->subscription->subscription_end->format('M d, Y') }}</strong>
                </div>
                @if($item->subscription->is_trial)
                    <div style="background: rgba(251, 146, 60, 0.3); padding: 6px 12px; border-radius: 6px; margin-top: 4px; text-align: center;">
                        🕐 Trial Period
                    </div>
                @endif
                @if($item->subscription->isCancellationPending())
                    <div style="background: rgba(239, 68, 68, 0.2); padding: 8px 12px; border-radius: 6px; margin-top: 8px; border: 1px solid rgba(239, 68, 68, 0.5);">
                        <div style="font-weight: 600; color: #991b1b; margin-bottom: 4px;">⚠️ Gekündigt - läuft bis Laufzeitende</div>
                        <div style="font-size: 12px; color: #991b1b;">
                            Endet am: {{ $item->subscription->cancellation_date->format('d.m.Y') }}
                            (noch {{ $item->subscription->daysUntilCancellation() }} Tage)
                        </div>
                        <div style="font-size: 11px; color: #991b1b; margin-top: 4px; font-style: italic;">
                            Keine automatische Verlängerung
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Available Add-ons Section --}}
    @if($availableFeatures->count() > 0 || $operatingUnit)
        <div style="padding: 24px; background: #f0f9ff; border-bottom: 1px solid #e5e7eb;">
            <div style="font-size: 16px; font-weight: 700; color: #1e40af; margin-bottom: 16px;">
                📦 Available Add-ons
            </div>

            {{-- Available Features --}}
            @if($availableFeatures->count() > 0)
                <div style="margin-bottom: 20px;">
                    <div style="font-size: 13px; font-weight: 600; color: #6b7280; margin-bottom: 10px; text-transform: uppercase;">
                        Additional Features
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        @foreach($availableFeatures as $feature)
                            <div style="background: white; border: 2px solid #e5e7eb; border-radius: 8px; padding: 16px; display: flex; justify-content: space-between; align-items: center;">
                                <div style="flex: 1;">
                                    <div style="font-weight: 600; color: #1f2937; font-size: 15px; margin-bottom: 4px;">{{ $feature->name }}</div>
                                    @if($feature->description)
                                        <div style="font-size: 12px; color: #6b7280;">{{ $feature->description }}</div>
                                    @endif
                                </div>
                                <div style="text-align: right; margin-left: 16px;">
                                    <div style="font-size: 18px; font-weight: 700; color: #1f2937; margin-bottom: 4px;">
                                        €{{ number_format($feature->price_monthly, 0) }}<span style="font-size: 12px; font-weight: 400; color: #6b7280;">/mo</span>
                                    </div>
                                    <button
                                        wire:click="bookItem('{{ $feature->code }}', false, 'monthly')"
                                        style="background: #3b82f6; color: white; padding: 6px 16px; border: none; border-radius: 6px; font-weight: 600; font-size: 13px; cursor: pointer;"
                                    >
                                        Add Feature
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Operating Units --}}
            @if($operatingUnit)
                @php
                    $isRoute = $operatingUnit->code === 'ins_operating_unit';
                    $unitLabel = $isRoute ? 'Strecke' : 'Betriebsteil';
                    $unitLabelPlural = $isRoute ? 'Strecken' : 'Betriebsteile';
                    $icon = $isRoute ? '🛤️' : '🏢';
                    $description = $isRoute ? 'Erweitern Sie Ihre Infrastruktur durch zusätzliche Strecken' : 'Erweitern Sie Ihren Betrieb durch zusätzliche Betriebsteile';
                @endphp
                <div>
                    <div style="font-size: 13px; font-weight: 600; color: #6b7280; margin-bottom: 10px; text-transform: uppercase;">
                        {{ $unitLabelPlural }}
                    </div>
                    <div style="background: white; border: 2px solid #f59e0b; border-radius: 8px; padding: 16px; box-shadow: 0 1px 3px rgba(245, 158, 11, 0.1);">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                            <div style="flex: 1;">
                                <div style="font-weight: 600; color: #1f2937; font-size: 15px; margin-bottom: 4px;">
                                    {{ $icon }} Zusätzliche {{ $unitLabelPlural }}
                                </div>
                                <div style="font-size: 12px; color: #6b7280; margin-bottom: 8px;">
                                    {{ $description }}
                                </div>
                                <div style="background: #fef3c7; padding: 8px 12px; border-radius: 6px; display: inline-block;">
                                    <span style="font-size: 13px; color: #92400e; font-weight: 600;">
                                        Aktuell: {{ $currentOperatingUnits }} {{ $currentOperatingUnits > 1 ? $unitLabelPlural : $unitLabel }}
                                    </span>
                                    <span style="font-size: 11px; color: #92400e;"> (1 inklusive + {{ $currentOperatingUnits - 1 }} zusätzlich)</span>
                                </div>
                            </div>
                            <div style="text-align: right; margin-left: 16px;">
                                <div style="font-size: 20px; font-weight: 700; color: #1f2937; margin-bottom: 2px;">
                                    €{{ number_format($operatingUnit->price_monthly, 0) }}
                                </div>
                                <div style="font-size: 11px; font-weight: 400; color: #6b7280;">/Monat pro {{ $unitLabel }}</div>
                            </div>
                        </div>

                        @if(!$operatingUnit->max_quantity || $currentOperatingUnits < $operatingUnit->max_quantity)
                            <button
                                wire:click="increaseQuantity('{{ $operatingUnit->code }}')"
                                style="width: 100%; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; padding: 12px 20px; border: none; border-radius: 6px; font-weight: 700; font-size: 14px; cursor: pointer; box-shadow: 0 2px 4px rgba(245, 158, 11, 0.3);"
                            >
                                + {{ $unitLabel }} hinzufügen (€{{ number_format($operatingUnit->price_monthly, 0) }}/Monat)
                            </button>

                            @if($operatingUnit->max_quantity)
                                <div style="text-align: center; margin-top: 8px; font-size: 11px; color: #9ca3af;">
                                    Maximum: {{ $operatingUnit->max_quantity }} {{ $operatingUnit->max_quantity > 1 ? $unitLabelPlural : $unitLabel }}
                                </div>
                            @endif
                        @else
                            <div style="text-align: center; padding: 10px; background: #fef3c7; color: #92400e; border-radius: 6px; font-size: 13px; font-weight: 600;">
                                ⚠️ Maximale Anzahl erreicht ({{ $operatingUnit->max_quantity }} {{ $operatingUnit->max_quantity > 1 ? $unitLabelPlural : $unitLabel }})
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @else
        {{-- No add-ons available --}}
        <div style="padding: 24px; text-align: center; background: #f9fafb;">
            <div style="font-size: 14px; color: #6b7280;">
                ✓ All features included or already subscribed
            </div>
        </div>
    @endif

    {{-- Active Features List --}}
    @php
        $activeFeatures = $item->available_features->filter(function($feature) {
            return $feature->is_subscribed;
        });
    @endphp
    @if($activeFeatures->count() > 0)
        <div style="padding: 20px 24px; background: #f9fafb; border-top: 1px solid #e5e7eb;">
            <div style="font-size: 13px; font-weight: 600; color: #6b7280; margin-bottom: 10px;">
                ACTIVE FEATURES
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                @foreach($activeFeatures as $feature)
                    <div style="background: #d1fae5; color: #065f46; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;">
                        ✓ {{ $feature->name }}
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Cancellation Section --}}
    @if($item->subscription)
        <div style="padding: 20px 24px; border-top: 1px solid #e5e7eb;">
            @if($item->subscription->canRevertCancellation())
                {{-- Can revert cancellation (still within paid period) --}}
                <button
                    wire:click="revertCancellation('{{ $item->code }}')"
                    style="width: 100%; background: #10b981; color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer;"
                >
                    Kündigung zurückziehen
                </button>
            @elseif($item->subscription->status === 'active' && !$item->subscription->isCancellationPending())
                {{-- Active subscription without cancellation - show cancel button --}}
                <button
                    wire:click="cancelSubscription('{{ $item->code }}')"
                    wire:confirm="Möchten Sie wirklich kündigen? Das Modul läuft bis zum Ende der bezahlten Laufzeit ({{ $item->subscription->subscription_end->format('d.m.Y') }}) und wird dann nicht automatisch verlängert. Alle zugehörigen Features und Betriebsteile werden ebenfalls gekündigt."
                    style="width: 100%; background: #ef4444; color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer;"
                >
                    Subscription kündigen
                </button>
            @endif
        </div>
    @endif
</div>
