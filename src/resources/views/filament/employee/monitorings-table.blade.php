@php
    $employee = $getRecord();
    $getTranslation = function($key, $fallback) {
        return \App\Models\Translation::getTranslation($key, $fallback);
    };
    $monitorings = $employee->monitorings()->with('monitoringCycle')->get();
@endphp

<div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235);">
    <div style="padding: 16px 24px; border-bottom: 1px solid rgb(229 231 235);">
        <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39);">
            {{ $getTranslation('railsky.tabs.employee.monitorings', 'Überwachungen') }}
        </h3>
    </div>

    @if($monitorings->count() > 0)
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background-color: rgb(249 250 251); border-bottom: 1px solid rgb(229 231 235);">
                    <tr>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.type', 'Typ') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.start_date', 'Startdatum') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.end_date', 'Enddatum') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.status', 'Status') }}
                        </th>
                    </tr>
                </thead>
                <tbody style="background-color: white;">
                    @foreach($monitorings as $monitoring)
                        <tr style="border-bottom: 1px solid rgb(229 231 235);">
                            <td style="padding: 16px 24px; font-size: 14px; font-weight: 500; color: rgb(17 24 39);">
                                {{ $monitoring->monitoring_type ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
                                @if($monitoring->monitoringCycle)
                                    <div style="font-size: 12px; color: rgb(107 114 128);">{{ $monitoring->monitoringCycle->name }}</div>
                                @endif
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                {{ $monitoring->start_date ? $monitoring->start_date->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                {{ $monitoring->end_date ? $monitoring->end_date->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                <span style="display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500;
                                    @if($monitoring->status === 'active') background-color: rgb(220 252 231); color: rgb(22 101 52); border: 1px solid rgb(134 239 172);
                                    @elseif($monitoring->status === 'completed') background-color: rgb(219 234 254); color: rgb(30 64 175); border: 1px solid rgb(147 197 253);
                                    @else background-color: rgb(243 244 246); color: rgb(55 65 81); border: 1px solid rgb(209 213 219);
                                    @endif">
                                    {{ ucfirst($monitoring->status ?? $getTranslation('railsky.labels.not_available', 'N/A')) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div style="text-align: center; padding: 48px 0;">
            <div style="color: rgb(156 163 175);">
                <svg style="margin: 0 auto; height: 64px; width: 64px; margin-bottom: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
            </div>
            <h3 style="font-size: 18px; font-weight: 500; color: rgb(17 24 39); margin-bottom: 8px;">
                {{ $getTranslation('railsky.messages.no_monitorings', 'Keine Überwachungen vorhanden') }}
            </h3>
            <p style="color: rgb(107 114 128);">
                {{ $getTranslation('railsky.messages.no_monitorings_desc', 'Für diesen Mitarbeiter sind noch keine Überwachungen erfasst.') }}
            </p>
        </div>
    @endif
</div>