@php
    $statusBadge = function (bool $isActive) {
        $bg = $isActive ? 'rgb(220 252 231)' : 'rgb(254 226 226)';
        $color = $isActive ? 'rgb(22 101 52)' : 'rgb(153 27 27)';
        $border = $isActive ? 'rgb(134 239 172)' : 'rgb(252 165 165)';
        $label = $isActive ? __('railsky.labels.active') : __('railsky.labels.inactive');

        return "<span style=\"display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500; border: 1px solid; background-color: {$bg}; color: {$color}; border-color: {$border};\">{$label}</span>";
    };
@endphp

<div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235); padding: 16px 24px; margin-bottom: 16px;">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
        <div>
            <div style="font-size: 18px; font-weight: 600; color: rgb(17 24 39);">
                {{ $function->display_name }}
                @if($assignment->is_primary)
                    <span style="margin-left: 8px; display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 500; background-color: rgb(219 234 254); color: rgb(30 64 175);">
                        {{ __('railsky.labels.is_primary') }}
                    </span>
                @endif
            </div>
            @if($function->description)
                <div style="font-size: 14px; color: rgb(107 114 128); margin-top: 4px;">{{ $function->description }}</div>
            @endif
        </div>
        {!! $statusBadge($assignment->is_active) !!}
    </div>
    <div style="display: flex; gap: 32px; margin-top: 12px; font-size: 14px; color: rgb(75 85 99);">
        <div>{{ __('railsky.labels.assigned_at') }}: {{ $assignment->assigned_at?->format('d.m.Y') ?? __('railsky.labels.not_available') }}</div>
        @if($assignment->valid_until)
            <div>{{ __('railsky.labels.valid_until') }}: {{ $assignment->valid_until->format('d.m.Y') }}</div>
        @endif
    </div>
    @if($assignment->notes)
        <div style="margin-top: 8px; font-size: 14px; color: rgb(75 85 99);">{{ $assignment->notes }}</div>
    @endif
</div>
