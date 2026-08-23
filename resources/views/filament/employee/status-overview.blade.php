@php
    // Same palette the per-row badges use (EmployeeOverview::STATUS_PALETTE) — kept as one source
    // of truth rather than a second hardcoded copy that could silently drift out of sync.
    $statusLabelKeys = [
        'ok' => 'status_ok',
        'pending' => 'status_pending',
        'warning' => 'status_warning',
        'expired' => 'status_expired',
        'missing' => 'status_missing',
        'blocked' => 'status_blocked',
    ];
    $statusColors = collect(\App\Filament\Admin\Resources\EmployeeResource\Pages\EmployeeOverview::STATUS_PALETTE)
        ->map(fn ($colors, $status) => [...$colors, 'label' => __('railsky.labels.'.($statusLabelKeys[$status] ?? 'status_ok'))])
        ->all();

    $checkTypeLabels = [
        'medical' => __('railsky.tabs.employee.medical_examinations'),
        'monitoring' => __('railsky.tabs.employee.monitorings'),
        'qualifications' => __('railsky.tabs.employee.qualifications'),
        'driving_license' => __('railsky.tabs.employee.driving_licenses'),
        'additional_certificate' => __('railsky.tabs.employee.additional_certificates'),
    ];
@endphp

<div style="display: flex; flex-direction: column; gap: 16px;">
    @if($globalSuspension)
        <div style="display: flex; align-items: start; gap: 12px; border-radius: 8px; padding: 16px; background-color: rgb(254 226 226); border: 1px solid rgb(220 38 38); color: rgb(127 29 29);">
            <div>
                <div style="font-weight: 600; font-size: 14px;">{{ __('railsky.messages.employee_wide_suspension_active') }}</div>
                <div style="font-size: 14px; margin-top: 4px;">{{ $globalSuspension->suspensionReason->display_name ?? __('railsky.labels.not_available') }}</div>
            </div>
        </div>
    @endif

    @if($functionCards->isEmpty())
        <div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235); padding: 24px; font-size: 14px; color: rgb(107 114 128);">
            {{ __('railsky.messages.no_active_function_assigned') }}
        </div>
    @endif

    @foreach($functionCards as $card)
        @php
            $palette = $statusColors[$card['overall_status']] ?? $statusColors['ok'];
        @endphp
        <div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235); border-left: 4px solid {{ $palette['border'] }};">
            <div style="padding: 16px 24px; border-bottom: 1px solid rgb(229 231 235); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                <h3 style="font-size: 16px; font-weight: 600; color: rgb(17 24 39);">{{ $card['function']->display_name }}</h3>
                <span style="display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 9999px; font-size: 12px; font-weight: 500; border: 1px solid; background-color: {{ $palette['bg'] }}; color: {{ $palette['color'] }}; border-color: {{ $palette['border'] }};">
                    {{ $palette['label'] }}
                </span>
            </div>

            <div style="padding: 16px 24px; display: flex; flex-direction: column; gap: 8px;">
                @if($card['suspension'])
                    <div style="font-size: 14px; color: rgb(153 27 27);">
                        {{ __('railsky.messages.function_suspension_active') }}: {{ $card['suspension']->suspensionReason->display_name ?? __('railsky.labels.not_available') }}
                    </div>
                @endif

                @forelse($card['checks'] as $check)
                    @php
                        $checkPalette = $statusColors[$check['status']] ?? $statusColors['ok'];
                    @endphp
                    <div style="display: flex; align-items: center; justify-content: space-between; font-size: 14px;">
                        <span style="color: rgb(75 85 99);">
                            {{ $checkTypeLabels[$check['type']] ?? $check['type'] }}
                            @isset($check['count'])
                                ({{ $check['count'] }})
                            @endisset
                            @isset($check['date'])
                                @if($check['date'])
                                    — {{ $check['date']->format('d.m.Y') }}
                                @endif
                            @endisset
                        </span>
                        <span style="display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500; border: 1px solid; background-color: {{ $checkPalette['bg'] }}; color: {{ $checkPalette['color'] }}; border-color: {{ $checkPalette['border'] }};">
                            {{ $checkPalette['label'] }}
                        </span>
                    </div>
                @empty
                    <div style="font-size: 14px; color: rgb(156 163 175);">{{ __('railsky.messages.no_status_checks_for_function') }}</div>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
