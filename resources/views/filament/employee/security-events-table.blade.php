@php
    $employee = $getRecord();
    // Get security events where this employee is involved
    $securityEventInvolvements = \App\Models\SecurityEventInvolvedPerson::where('employee_id', $employee->id)
        ->with(['securityEvent.eventType', 'securityEvent.eventStatus'])
        ->get();
    $currentLocale = app()->getLocale();
    $nameField = $currentLocale === 'de' ? 'name_de' : ($currentLocale === 'en' ? 'name' : 'name_' . $currentLocale);
@endphp

<div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235);">
    <div style="padding: 16px 24px; border-bottom: 1px solid rgb(229 231 235);">
        <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39);">
            {{ __('railsky.tabs.employee.security_events') }}
        </h3>
    </div>

    @if($securityEventInvolvements->count() > 0)
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background-color: rgb(249 250 251); border-bottom: 1px solid rgb(229 231 235);">
                    <tr>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.event_number') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.event_type') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.date') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.responsibility') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.involvement_type') }}
                        </th>
                    </tr>
                </thead>
                <tbody style="background-color: white;">
                    @foreach($securityEventInvolvements as $involvement)
                        @php
                            $event = $involvement->securityEvent;
                            $responsibilityTexts = [
                                'fully_responsible' => __('railsky.responsibility.fully_responsible'),
                                'not_responsible' => __('railsky.responsibility.not_responsible'),
                                'partially_responsible' => __('railsky.responsibility.partially_responsible'),
                                'unknown' => __('railsky.responsibility.unknown')
                            ];
                            $involvementTexts = [
                                'directly_involved' => __('railsky.involvement.directly_involved'),
                                'witness' => __('railsky.involvement.witness'),
                                'affected' => __('railsky.involvement.affected'),
                                'responsible' => __('railsky.involvement.responsible'),
                                'supervisor' => __('railsky.involvement.supervisor'),
                                'other' => __('railsky.involvement.other')
                            ];
                        @endphp
                        <tr style="border-bottom: 1px solid rgb(229 231 235);">
                            <td style="padding: 16px 24px; font-size: 14px; font-weight: 500; color: rgb(17 24 39);">
                                {{ $event->event_number ?? __('railsky.labels.not_available') }}
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39); max-width: 12rem;">
                                {{ $event->eventType->{$nameField} ?? $event->eventType->name ?? __('railsky.labels.not_available') }}
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39); white-space: nowrap;">
                                {{ $event->occurrence_date ? $event->occurrence_date->format('d.m.Y') : __('railsky.labels.not_available') }}
                            </td>
                            <td style="padding: 16px 24px; white-space: nowrap;">
                                <span style="display: inline-flex; align-items: center; padding: 6px 12px; border-radius: 9999px; font-size: 12px; font-weight: 500; border: 1px solid;
                                    @if($involvement->responsibility_level === 'fully_responsible') background-color: rgb(254 226 226); color: rgb(153 27 27); border-color: rgb(252 165 165);
                                    @elseif($involvement->responsibility_level === 'not_responsible') background-color: rgb(220 252 231); color: rgb(22 101 52); border-color: rgb(134 239 172);
                                    @elseif($involvement->responsibility_level === 'partially_responsible') background-color: rgb(255 251 235); color: rgb(146 64 14); border-color: rgb(251 191 36);
                                    @else background-color: rgb(243 244 246); color: rgb(55 65 81); border-color: rgb(209 213 219);
                                    @endif">
                                    {{ $responsibilityTexts[$involvement->responsibility_level] ?? $responsibilityTexts['unknown'] }}
                                </span>
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39); white-space: nowrap;">
                                {{ $involvementTexts[$involvement->involvement_type] ?? $involvement->involvement_type }}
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
                </svg>
            </div>
            <h3 style="font-size: 18px; font-weight: 500; color: rgb(17 24 39); margin-bottom: 8px;">
                {{ __('railsky.messages.no_security_events') }}
            </h3>
            <p style="color: rgb(107 114 128);">
                {{ __('railsky.messages.no_security_events_desc') }}
            </p>
        </div>
    @endif
</div>