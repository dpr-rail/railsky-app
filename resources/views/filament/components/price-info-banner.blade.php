@if($type === 'scheduled')
    <div style="background: #fef3c7; border: 2px solid #f59e0b; padding: 16px; border-radius: 8px; margin-bottom: 16px;">
        <div style="display: flex; align-items: start; gap: 12px;">
            <svg style="width: 24px; height: 24px; color: #f59e0b; flex-shrink: 0; margin-top: 2px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div style="flex: 1;">
                <div style="font-weight: 700; color: #92400e; margin-bottom: 4px;">
                    📅 Geplante Preisänderung ab {{ $priceChange->effective_date->format('d.m.Y') }}
                </div>
                <div style="color: #78350f; font-size: 14px; line-height: 1.5;">
                    <strong>Neue Preise:</strong>
                    €{{ number_format($priceChange->new_price_monthly, 2) }}/Monat,
                    €{{ number_format($priceChange->new_price_yearly, 2) }}/Jahr
                    @if($priceChange->reason)
                        <br><strong>Begründung:</strong> {{ $priceChange->reason }}
                    @endif
                </div>
            </div>
        </div>
    </div>
@elseif($type === 'active')
    <div style="background: #dbeafe; border: 2px solid #3b82f6; padding: 16px; border-radius: 8px; margin-bottom: 16px;">
        <div style="display: flex; align-items: start; gap: 12px;">
            <svg style="width: 24px; height: 24px; color: #3b82f6; flex-shrink: 0; margin-top: 2px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div style="flex: 1;">
                <div style="font-weight: 700; color: #1e40af; margin-bottom: 4px;">
                    ℹ️ Aktuelle Preisänderung seit {{ $priceChange->effective_date->format('d.m.Y') }}
                </div>
                <div style="color: #1e3a8a; font-size: 14px;">
                    @if($priceChange->reason)
                        <strong>Begründung:</strong> {{ $priceChange->reason }}
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
