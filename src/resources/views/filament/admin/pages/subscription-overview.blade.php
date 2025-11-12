<x-filament-panels::page>
    @php
        $subscriptionOverview = $this->getSubscriptionOverview();
    @endphp

    {{-- Info Banner for Marketplace Link --}}
    <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 12px; padding: 16px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
        <div>
            <div style="color: white; font-size: 16px; font-weight: 600; margin-bottom: 4px;">
                🛒 Weitere Module & Features buchen
            </div>
            <div style="color: rgba(255,255,255,0.8); font-size: 13px;">
                Erweitern Sie Ihr Abo mit zusätzlichen Modulen, Features oder Betriebsteilen
            </div>
        </div>
        <a href="{{ \App\Filament\Admin\Pages\Marketplace::getUrl() }}"
           style="background: white; color: #059669; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; white-space: nowrap;">
            Zum Marketplace →
        </a>
    </div>

    @if($subscriptionOverview && count($subscriptionOverview['modules']) > 0)
    <div style="background: white; border: 2px solid #10b981; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
        {{-- Header --}}
        <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 20px; color: white;">
            <h2 style="font-size: 24px; font-weight: 700; margin: 0 0 8px 0;">📊 Ihre aktuellen Abonnements</h2>
            <p style="font-size: 14px; opacity: 0.9; margin: 0;">Übersicht nach Modulen gruppiert mit Features und Betriebsteilen</p>
        </div>

        {{-- Module Groups --}}
        @foreach($subscriptionOverview['modules'] as $moduleIndex => $module)
            {{-- Current Period Module --}}
            <div style="padding: 24px; {{ $moduleIndex > 0 ? 'border-top: 2px solid #e5e7eb;' : '' }}">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 10px; padding: 16px; margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h3 style="font-size: 20px; font-weight: 700; color: white; margin: 0 0 4px 0;">📦 {{ $module['name'] }}</h3>
                            <div style="font-size: 12px; color: rgba(255,255,255,0.8);">
                                Gültig bis: {{ $module['subscription_end'] }} · {{ ucfirst($module['billing_period']) === 'Monthly' ? 'Monatlich' : 'Jährlich' }}
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 14px; color: rgba(255,255,255,0.9); margin-bottom: 4px;">Basispreis</div>
                            <div style="font-size: 24px; font-weight: 700; color: white;">€{{ number_format($module['current_price'], 0) }}</div>
                        </div>
                    </div>
                </div>

                {{-- Features for this module --}}
                @if(count($module['features']) > 0)
                    <div style="margin-bottom: 16px;">
                        <div style="font-size: 13px; font-weight: 600; color: #6b7280; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">⭐ Zusätzliche Features</div>
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            @foreach($module['features'] as $feature)
                                <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 12px; display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <div style="font-weight: 600; color: #1f2937; font-size: 14px;">{{ $feature['name'] }}</div>
                                        <div style="font-size: 11px; color: #6b7280;">Bis: {{ $feature['subscription_end'] }}</div>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-size: 16px; font-weight: 700; color: #1f2937;">€{{ number_format($feature['current_price'], 0) }}</div>
                                        @if($feature['has_price_change'])
                                            <div style="font-size: 10px; color: #f59e0b;">⚠️ Preisänderung {{ $feature['price_change_date'] }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Operating Units for this module --}}
                @if(count($module['operating_units']) > 0)
                    <div style="margin-bottom: 16px;">
                        <div style="font-size: 13px; font-weight: 600; color: #6b7280; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">🏢 Betriebsteile</div>
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            @foreach($module['operating_units'] as $ou)
                                <div style="background: #fef3c7; border: 1px solid #fde68a; border-radius: 8px; padding: 12px; display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <div style="font-weight: 600; color: #1f2937; font-size: 14px;">{{ $ou['name'] }}</div>
                                        <div style="font-size: 11px; color: #6b7280;">Menge: {{ $ou['quantity'] }} · Bis: {{ $ou['subscription_end'] }}</div>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-size: 16px; font-weight: 700; color: #1f2937;">€{{ number_format($ou['current_total'], 0) }}</div>
                                        <div style="font-size: 10px; color: #6b7280;">€{{ number_format($ou['current_price'], 0) }} × {{ $ou['quantity'] }}</div>
                                        @if($ou['has_price_change'])
                                            <div style="font-size: 10px; color: #f59e0b;">⚠️ Preisänderung {{ $ou['price_change_date'] }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Module Total --}}
                <div style="background: #f9fafb; border-radius: 8px; padding: 12px; display: flex; justify-content: space-between; align-items: center;">
                    <div style="font-size: 15px; font-weight: 600; color: #1f2937;">Gesamt aktuell:</div>
                    <div style="font-size: 20px; font-weight: 700; color: #10b981;">€{{ number_format($module['current_total'], 0) }}</div>
                </div>

                {{-- Next Renewal Pricing --}}
                @if($module['has_price_change'] || collect($module['features'])->contains('has_price_change', true) || collect($module['operating_units'])->contains('has_price_change', true))
                    <div style="margin-top: 16px; padding: 16px; background: #fef3c7; border: 2px solid #f59e0b; border-radius: 8px;">
                        <div style="font-size: 14px; font-weight: 600; color: #92400e; margin-bottom: 12px;">⚠️ Preisänderungen bei nächster Verlängerung</div>

                        {{-- Module price change --}}
                        @if($module['has_price_change'])
                            <div style="margin-bottom: 8px;">
                                <div style="font-size: 13px; color: #92400e;">
                                    <strong>{{ $module['name'] }}:</strong> €{{ number_format($module['current_price'], 0) }} → <strong>€{{ number_format($module['next_price'], 0) }}</strong>
                                </div>
                                <div style="font-size: 11px; color: #78350f; margin-top: 2px;">
                                    Ab {{ $module['price_change_date'] }}
                                    @if($module['price_change_reason'])
                                        · {{ $module['price_change_reason'] }}
                                    @endif
                                </div>
                            </div>
                        @endif

                        {{-- Feature price changes --}}
                        @foreach($module['features'] as $feature)
                            @if($feature['has_price_change'])
                                <div style="margin-bottom: 8px;">
                                    <div style="font-size: 13px; color: #92400e;">
                                        <strong>{{ $feature['name'] }}:</strong> €{{ number_format($feature['current_price'], 0) }} → <strong>€{{ number_format($feature['next_price'], 0) }}</strong>
                                    </div>
                                    <div style="font-size: 11px; color: #78350f; margin-top: 2px;">
                                        Ab {{ $feature['price_change_date'] }}
                                        @if($feature['price_change_reason'])
                                            · {{ $feature['price_change_reason'] }}
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach

                        {{-- Operating unit price changes --}}
                        @foreach($module['operating_units'] as $ou)
                            @if($ou['has_price_change'])
                                <div style="margin-bottom: 8px;">
                                    <div style="font-size: 13px; color: #92400e;">
                                        <strong>{{ $ou['name'] }} ({{ $ou['quantity'] }}x):</strong> €{{ number_format($ou['current_total'], 0) }} → <strong>€{{ number_format($ou['next_total'], 0) }}</strong>
                                    </div>
                                    <div style="font-size: 11px; color: #78350f; margin-top: 2px;">
                                        Ab {{ $ou['price_change_date'] }}
                                        @if($ou['price_change_reason'])
                                            · {{ $ou['price_change_reason'] }}
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach

                        <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid #fde68a; display: flex; justify-content: space-between; align-items: center;">
                            <div style="font-size: 14px; font-weight: 600; color: #92400e;">Neuer Gesamtpreis:</div>
                            <div>
                                <div style="font-size: 20px; font-weight: 700; color: #f59e0b;">€{{ number_format($module['next_total'], 0) }}</div>
                                @if($module['next_total'] > $module['current_total'])
                                    <div style="font-size: 12px; color: #ef4444; font-weight: 600; text-align: right;">
                                        +€{{ number_format($module['next_total'] - $module['current_total'], 0) }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div style="margin-top: 16px; padding: 12px; background: #d1fae5; border-radius: 8px; text-align: center; font-size: 13px; color: #065f46; font-weight: 600;">
                        ✓ Keine Preisänderungen bei nächster Verlängerung
                    </div>
                @endif
            </div>
        @endforeach

        {{-- Bundle Discount --}}
        @if($subscriptionOverview['bundle_discount'])
            <div style="padding: 20px 24px; background: linear-gradient(135deg, rgba(168, 85, 247, 0.1) 0%, rgba(139, 92, 246, 0.15) 100%); border-top: 2px solid #e5e7eb;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div style="font-size: 16px; font-weight: 700; color: #7c3aed; margin-bottom: 4px;">
                            🎁 {{ $subscriptionOverview['bundle_discount']['name'] }}
                        </div>
                        @if($subscriptionOverview['bundle_discount']['description'])
                            <div style="font-size: 12px; color: #6b7280;">{{ $subscriptionOverview['bundle_discount']['description'] }}</div>
                        @endif
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 14px; color: #6b7280; margin-bottom: 4px;">Rabatt aktuell</div>
                        <div style="font-size: 24px; font-weight: 700; color: #7c3aed;">
                            -€{{ number_format($subscriptionOverview['bundle_discount']['current_discount_amount'], 0) }}
                        </div>
                        @if($subscriptionOverview['bundle_discount']['discount_type'] === 'percentage')
                            <div style="font-size: 12px; color: #9333ea; font-weight: 600;">
                                {{ $subscriptionOverview['bundle_discount']['discount_value'] }}% Rabatt
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Show discount for next period if different --}}
                @if($subscriptionOverview['bundle_discount']['next_discount_amount'] != $subscriptionOverview['bundle_discount']['current_discount_amount'])
                    <div style="margin-top: 12px; padding-top: 12px; border-top: 1px dashed #c4b5fd; display: flex; justify-content: space-between; align-items: center;">
                        <div style="font-size: 13px; color: #7c3aed; font-weight: 600;">Rabatt nächste Periode:</div>
                        <div style="font-size: 18px; font-weight: 700; color: #a855f7;">
                            -€{{ number_format($subscriptionOverview['bundle_discount']['next_discount_amount'], 0) }}
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Grand Total --}}
        <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 20px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 18px; font-weight: 600; color: white;">Gesamtkosten alle Module:</div>
                @if($subscriptionOverview['bundle_discount'])
                    <div style="font-size: 12px; color: rgba(255,255,255,0.8); margin-top: 2px;">
                        Nach Bundle-Rabatt
                    </div>
                @endif
                @if($subscriptionOverview['has_price_changes'])
                    <div style="font-size: 12px; color: rgba(255,255,255,0.8); margin-top: 2px;">
                        Bei nächster Verlängerung mit Preisänderungen
                    </div>
                @endif
            </div>
            <div style="text-align: right;">
                @if($subscriptionOverview['bundle_discount'])
                    <div style="font-size: 14px; color: rgba(255,255,255,0.7); text-decoration: line-through; margin-bottom: 4px;">
                        €{{ number_format($subscriptionOverview['current_total_before_discount'], 0) }}
                    </div>
                @endif
                <div style="font-size: 28px; font-weight: 700; color: white;">€{{ number_format($subscriptionOverview['current_total'], 0) }}</div>
                @if($subscriptionOverview['has_price_changes'] && $subscriptionOverview['next_total'] != $subscriptionOverview['current_total'])
                    <div style="font-size: 14px; color: #fef3c7; font-weight: 600; margin-top: 4px;">
                        Neu: €{{ number_format($subscriptionOverview['next_total'], 0) }}
                        @if($subscriptionOverview['next_total'] > $subscriptionOverview['current_total'])
                            <span style="color: #fca5a5;">(+€{{ number_format($subscriptionOverview['next_total'] - $subscriptionOverview['current_total'], 0) }})</span>
                        @elseif($subscriptionOverview['next_total'] < $subscriptionOverview['current_total'])
                            <span style="color: #6ee7b7;">(-€{{ number_format($subscriptionOverview['current_total'] - $subscriptionOverview['next_total'], 0) }})</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
    @else
    <div style="background: white; border: 2px solid #e5e7eb; border-radius: 12px; padding: 40px; text-align: center;">
        <div style="font-size: 48px; margin-bottom: 16px;">📭</div>
        <h3 style="font-size: 20px; font-weight: 700; color: #1f2937; margin-bottom: 8px;">Keine aktiven Abonnements</h3>
        <p style="font-size: 14px; color: #6b7280; margin-bottom: 24px;">
            Sie haben derzeit keine aktiven Abonnements. Besuchen Sie den Marketplace, um Module und Features zu buchen.
        </p>
        <a href="{{ \App\Filament\Admin\Pages\Marketplace::getUrl() }}"
           style="display: inline-block; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600;">
            🛒 Zum Marketplace
        </a>
    </div>
    @endif
</x-filament-panels::page>
