<div style="background: #f3f4f6; padding: 20px; border-radius: 8px; border: 2px solid #d1d5db;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        {{-- Monthly Price --}}
        <div>
            <div style="font-size: 12px; color: #6b7280; font-weight: 600; margin-bottom: 8px;">MONATLICHER PREIS</div>
            <div style="display: flex; align-items: baseline; gap: 12px; margin-bottom: 4px;">
                <span style="font-size: 14px; color: #9ca3af; text-decoration: line-through;">
                    €{{ number_format($currentMonthly, 2) }}
                </span>
                <span style="font-size: 24px; font-weight: 700; color: {{ $diffMonthly >= 0 ? '#dc2626' : '#10b981' }};">
                    €{{ number_format($newMonthly, 2) }}
                </span>
            </div>
            <div style="font-size: 13px; color: {{ $diffMonthly >= 0 ? '#dc2626' : '#10b981' }}; font-weight: 600;">
                {{ $diffMonthly >= 0 ? '+' : '' }}€{{ number_format($diffMonthly, 2) }}
                ({{ $diffPercentMonthly >= 0 ? '+' : '' }}{{ $diffPercentMonthly }}%)
            </div>
        </div>

        {{-- Yearly Price --}}
        <div>
            <div style="font-size: 12px; color: #6b7280; font-weight: 600; margin-bottom: 8px;">JÄHRLICHER PREIS</div>
            <div style="display: flex; align-items: baseline; gap: 12px; margin-bottom: 4px;">
                <span style="font-size: 14px; color: #9ca3af; text-decoration: line-through;">
                    €{{ number_format($currentYearly, 2) }}
                </span>
                <span style="font-size: 24px; font-weight: 700; color: {{ $diffYearly >= 0 ? '#dc2626' : '#10b981' }};">
                    €{{ number_format($newYearly, 2) }}
                </span>
            </div>
            <div style="font-size: 13px; color: {{ $diffYearly >= 0 ? '#dc2626' : '#10b981' }}; font-weight: 600;">
                {{ $diffYearly >= 0 ? '+' : '' }}€{{ number_format($diffYearly, 2) }}
                ({{ $diffPercentYearly >= 0 ? '+' : '' }}{{ $diffPercentYearly }}%)
            </div>
        </div>
    </div>

    <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #d1d5db;">
        <div style="display: flex; align-items: center; gap: 8px; color: #6b7280; font-size: 13px;">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span>Neue Preise gelten für alle Neuabschlüsse und Verlängerungen ab dem Gültigkeitsdatum</span>
        </div>
    </div>
</div>
