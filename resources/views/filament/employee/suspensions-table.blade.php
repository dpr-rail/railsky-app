@php
    $employee = $getRecord();
    $suspensions = $employee->suspensions()->with('suspensionReason')->get();
@endphp

<div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235);">
    <div style="padding: 16px 24px; border-bottom: 1px solid rgb(229 231 235);">
        <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39);">
            {{ __('railsky.tabs.employee.suspensions') }}
        </h3>
    </div>

    @if($suspensions->count() > 0)
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background-color: rgb(249 250 251); border-bottom: 1px solid rgb(229 231 235);">
                    <tr>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.suspension_type') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.start_date') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.end_date') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.status') }}
                        </th>
                    </tr>
                </thead>
                <tbody style="background-color: white;">
                    @foreach($suspensions as $suspension)
                        <tr style="border-bottom: 1px solid rgb(229 231 235);">
                            <td style="padding: 16px 24px; font-size: 14px; font-weight: 500; color: rgb(17 24 39);">
                                {{ $suspension->suspensionReason->name ?? __('railsky.labels.not_available') }}
                                @if($suspension->suspensionReason->description)
                                    <div style="font-size: 12px; color: rgb(107 114 128);">{{ $suspension->suspensionReason->description }}</div>
                                @endif
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                {{ $suspension->start_date ? $suspension->start_date->format('d.m.Y') : __('railsky.labels.not_available') }}
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                {{ $suspension->end_date ? $suspension->end_date->format('d.m.Y') : '-' }}
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                <span style="display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500;
                                    @if($suspension->status === 'active') background-color: rgb(254 226 226); color: rgb(153 27 27); border: 1px solid rgb(252 165 165);
                                    @elseif($suspension->status === 'lifted') background-color: rgb(220 252 231); color: rgb(22 101 52); border: 1px solid rgb(134 239 172);
                                    @else background-color: rgb(243 244 246); color: rgb(55 65 81); border: 1px solid rgb(209 213 219);
                                    @endif">
                                    @if($suspension->status === 'active')
                                        {{ __('railsky.status.active') }}
                                    @elseif($suspension->status === 'lifted')
                                        {{ __('railsky.status.lifted') }}
                                    @else
                                        {{ __('railsky.labels.not_available') }}
                                    @endif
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
            <h3 style="font-size: 18px; font-weight: 500; color: rgb(17 24 39); margin-bottom: 8px;">
                {{ __('railsky.messages.no_suspensions') }}
            </h3>
            <p style="color: rgb(107 114 128);">
                {{ __('railsky.messages.no_suspensions_desc') }}
            </p>
        </div>
    @endif
</div>