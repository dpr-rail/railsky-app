@php
    $savings = ($item->price_monthly * 12) - $item->price_yearly;
    $savingsPercent = $savings > 0 ? round(($savings / ($item->price_monthly * 12)) * 100) : 0;
@endphp

<div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
    {{-- Header with gradient --}}
    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 24px; color: white;">
        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
            <span style="background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600; text-transform: uppercase;">
                {{ ucfirst(str_replace('_', ' ', $item->item_type)) }}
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

    {{-- Pricing Cards --}}
    <div style="padding: 24px; background: #f9fafb;">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            {{-- Monthly --}}
            <div style="background: white; border: 2px solid #e5e7eb; border-radius: 8px; padding: 20px; text-align: center;">
                <div style="font-size: 11px; font-weight: 700; color: #6b7280; text-transform: uppercase; margin-bottom: 8px;">
                    Monthly
                </div>
                <div style="font-size: 32px; font-weight: 800; color: #1f2937; line-height: 1;">
                    €{{ number_format($item->price_monthly, 0) }}
                </div>
                <div style="font-size: 12px; color: #9ca3af; margin-top: 4px;">
                    €{{ number_format($item->price_monthly * 12, 0) }}/year
                </div>
            </div>

            {{-- Yearly (Best Value) --}}
            <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: 3px solid #059669; border-radius: 8px; padding: 20px; text-align: center; position: relative;">
                @if($savings > 0)
                    <div style="position: absolute; top: -10px; right: 10px; background: #ef4444; color: white; padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 700;">
                        SAVE {{ $savingsPercent }}%
                    </div>
                @endif
                <div style="font-size: 11px; font-weight: 700; color: rgba(255,255,255,0.9); text-transform: uppercase; margin-bottom: 8px;">
                    Yearly
                </div>
                <div style="font-size: 32px; font-weight: 800; color: white; line-height: 1;">
                    €{{ number_format($item->price_yearly, 0) }}
                </div>
                <div style="font-size: 12px; color: rgba(255,255,255,0.8); margin-top: 4px;">
                    Best Value!
                </div>
            </div>
        </div>
    </div>

    {{-- Additional Info --}}
    @if($item->requires_module || ($item->is_subscribed && $item->subscription))
        <div style="padding: 16px 24px; border-top: 1px solid #e5e7eb; background: #fef3c7;">
            @if($item->requires_module)
                <div style="background: #3b82f6; color: white; padding: 8px 12px; border-radius: 6px; font-size: 13px; margin-bottom: 12px; display: inline-block;">
                    ℹ️ Requires {{ ucfirst($item->requires_module) }} Module
                </div>
            @endif

            @if($item->is_subscribed && $item->subscription)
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
                    @if($item->item_type === 'operating_unit')
                        <div style="display: flex; justify-content: space-between; padding: 4px 0;">
                            <span style="color: #6b7280;">Quantity:</span>
                            <strong>{{ $item->current_quantity }}</strong>
                        </div>
                    @endif
                    <div style="display: flex; justify-content: space-between; padding: 4px 0;">
                        <span style="color: #6b7280;">Expires:</span>
                        <strong>{{ $item->subscription->subscription_end->format('M d, Y') }}</strong>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Action Buttons --}}
    <div style="padding: 24px; border-top: 1px solid #e5e7eb;">
        @if($item->is_subscribed)
            @if($item->item_type === 'operating_unit' && (!$item->max_quantity || $item->current_quantity < $item->max_quantity))
                <button
                    wire:click="increaseQuantity('{{ $item->code }}')"
                    style="width: 100%; background: #10b981; color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 700; font-size: 16px; cursor: pointer;"
                >
                    Add More Units
                </button>
            @else
                <div style="text-align: center; padding: 12px; background: #d1fae5; color: #065f46; border-radius: 8px; font-weight: 600;">
                    ✓ Active Subscription
                </div>
            @endif
        @else
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <button
                    wire:click="bookItem('{{ $item->code }}', false, 'yearly')"
                    style="width: 100%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 16px 24px; border: none; border-radius: 8px; font-weight: 700; font-size: 18px; cursor: pointer; box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);"
                >
                    🎉 Subscribe Yearly
                </button>

                <button
                    wire:click="bookItem('{{ $item->code }}', false, 'monthly')"
                    style="width: 100%; background: white; color: #374151; padding: 14px 24px; border: 2px solid #d1d5db; border-radius: 8px; font-weight: 600; font-size: 16px; cursor: pointer;"
                >
                    Subscribe Monthly
                </button>

                @if(!$item->is_core_feature && $item->trial_days > 0)
                    <button
                        wire:click="bookItem('{{ $item->code }}', true, 'monthly')"
                        style="width: 100%; background: transparent; color: #3b82f6; padding: 10px 24px; border: 2px solid #3b82f6; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer;"
                    >
                        🆓 Start {{ $item->trial_days }}-Day Free Trial
                    </button>
                @endif
            </div>
        @endif
    </div>
</div>
