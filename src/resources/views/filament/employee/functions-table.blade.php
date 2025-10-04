@php
    $employee = $getRecord();
    $getTranslation = function($key, $fallback) {
        return \App\Models\Translation::getTranslation($key, $fallback);
    };
    $functionAssignments = $employee->functionAssignments()->with('employeeFunction')->get();
@endphp

<div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235);">
    <div style="padding: 16px 24px; border-bottom: 1px solid rgb(229 231 235);">
        <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39);">
            {{ $getTranslation('railsky.tabs.employee.functions', 'Funktionen') }}
        </h3>
    </div>

    @if($functionAssignments->count() > 0)
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background-color: rgb(249 250 251); border-bottom: 1px solid rgb(229 231 235);">
                    <tr>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.function', 'Funktion') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.assigned_at', 'Zugewiesen am') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.status', 'Status') }}
                        </th>
                    </tr>
                </thead>
                <tbody style="background-color: white;">
                    @foreach($functionAssignments as $assignment)
                        <tr style="border-bottom: 1px solid rgb(229 231 235);">
                            <td style="padding: 16px 24px;">
                                <div style="font-size: 14px; font-weight: 500; color: rgb(17 24 39);">
                                    {{ $assignment->employeeFunction->name ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
                                </div>
                                @if($assignment->employeeFunction->description)
                                    <div style="font-size: 14px; color: rgb(107 114 128);">
                                        {{ $assignment->employeeFunction->description }}
                                    </div>
                                @endif
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39); white-space: nowrap;">
                                {{ $assignment->assigned_at ? $assignment->assigned_at->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                            </td>
                            <td style="padding: 16px 24px; white-space: nowrap;">
                                <span style="display: inline-flex; align-items: center; padding: 6px 12px; border-radius: 9999px; font-size: 12px; font-weight: 500; border: 1px solid;
                                    @if($assignment->is_active) background-color: rgb(220 252 231); color: rgb(22 101 52); border-color: rgb(134 239 172);
                                    @else background-color: rgb(254 226 226); color: rgb(153 27 27); border-color: rgb(252 165 165);
                                    @endif">
                                    {{ $assignment->is_active ? $getTranslation('railsky.labels.active', 'Aktiv') : $getTranslation('railsky.labels.inactive', 'Inaktiv') }}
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0H8m8 0v2a2 2 0 002 2h4a2 2 0 002-2V8a2 2 0 00-2-2h-4z" />
                </svg>
            </div>
            <h3 style="font-size: 18px; font-weight: 500; color: rgb(17 24 39); margin-bottom: 8px;">
                {{ $getTranslation('railsky.messages.no_functions', 'Keine Funktionen zugewiesen') }}
            </h3>
            <p style="color: rgb(107 114 128);">
                {{ $getTranslation('railsky.messages.no_functions_desc', 'Diesem Mitarbeiter sind noch keine Funktionen zugewiesen.') }}
            </p>
        </div>
    @endif
</div>