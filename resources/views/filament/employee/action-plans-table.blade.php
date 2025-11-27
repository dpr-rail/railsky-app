@php
    $employee = $getRecord();
    $getTranslation = function($key, $fallback) {
        return \App\Models\Translation::getTranslation($key, $fallback);
    };
    $actionPlans = $employee->actionPlans()->with(['suspension.suspensionReason', 'tasks'])->get();
@endphp

<div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235);">
    <div style="padding: 16px 24px; border-bottom: 1px solid rgb(229 231 235);">
        <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39);">
            {{ $getTranslation('railsky.tabs.employee.action_plans', 'Aktionspläne') }}
        </h3>
    </div>

    @if($actionPlans->count() > 0)
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background-color: rgb(249 250 251); border-bottom: 1px solid rgb(229 231 235);">
                    <tr>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.title', 'Titel') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.type', 'Typ') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.deadline', 'Frist') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.progress', 'Fortschritt') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.status', 'Status') }}
                        </th>
                    </tr>
                </thead>
                <tbody style="background-color: white;">
                    @foreach($actionPlans as $actionPlan)
                        <tr style="border-bottom: 1px solid rgb(229 231 235);">
                            <td style="padding: 16px 24px; font-size: 14px; font-weight: 500; color: rgb(17 24 39);">
                                {{ $actionPlan->title }}
                                @if($actionPlan->description)
                                    <div style="font-size: 12px; color: rgb(107 114 128);">{{ \Illuminate\Support\Str::limit($actionPlan->description, 50) }}</div>
                                @endif
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                @if($actionPlan->suspension)
                                    <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px; font-size: 12px; background-color: rgb(254 226 226); color: rgb(153 27 27); border: 1px solid rgb(252 165 165);">
                                        {{ $getTranslation('railsky.action_plan.from_suspension', 'Aus Sperrung') }}
                                    </span>
                                    <div style="font-size: 12px; color: rgb(107 114 128); margin-top: 4px;">{{ $actionPlan->suspension->suspensionReason->name ?? '' }}</div>
                                @else
                                    <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px; font-size: 12px; background-color: rgb(219 234 254); color: rgb(29 78 216); border: 1px solid rgb(147 197 253);">
                                        {{ $getTranslation('railsky.action_plan.standalone', 'Eigenständig') }}
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                @if($actionPlan->deadline)
                                    {{ $actionPlan->deadline->format('d.m.Y') }}
                                    @if($actionPlan->isOverdue())
                                        <div style="font-size: 12px; color: rgb(220 38 38);">{{ $getTranslation('railsky.labels.overdue', 'Überfällig') }}</div>
                                    @endif
                                @else
                                    <span style="color: rgb(156 163 175);">-</span>
                                @endif
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <div style="flex: 1; height: 6px; background-color: rgb(229 231 235); border-radius: 3px; overflow: hidden;">
                                        <div style="height: 100%; background-color: rgb(59 130 246); width: {{ $actionPlan->getProgressPercentage() }}%;"></div>
                                    </div>
                                    <span style="font-size: 12px; color: rgb(107 114 128); min-width: 45px;">{{ $actionPlan->getProgressPercentage() }}%</span>
                                </div>
                                <div style="font-size: 12px; color: rgb(107 114 128); margin-top: 4px;">
                                    {{ $actionPlan->completed_tasks }} / {{ $actionPlan->total_tasks }} {{ $getTranslation('railsky.labels.tasks', 'Aufgaben') }}
                                </div>
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                <span style="display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500;
                                    @if($actionPlan->status === 'in_progress') background-color: rgb(254 243 199); color: rgb(146 64 14); border: 1px solid rgb(253 230 138);
                                    @elseif($actionPlan->status === 'completed') background-color: rgb(220 252 231); color: rgb(22 101 52); border: 1px solid rgb(134 239 172);
                                    @elseif($actionPlan->status === 'failed') background-color: rgb(254 226 226); color: rgb(153 27 27); border: 1px solid rgb(252 165 165);
                                    @elseif($actionPlan->status === 'cancelled') background-color: rgb(243 244 246); color: rgb(75 85 99); border: 1px solid rgb(209 213 219);
                                    @else background-color: rgb(243 244 246); color: rgb(55 65 81); border: 1px solid rgb(209 213 219);
                                    @endif">
                                    @if($actionPlan->status === 'in_progress')
                                        {{ $getTranslation('railsky.status.in_progress', 'In Bearbeitung') }}
                                    @elseif($actionPlan->status === 'completed')
                                        {{ $getTranslation('railsky.status.completed', 'Abgeschlossen') }}
                                    @elseif($actionPlan->status === 'failed')
                                        {{ $getTranslation('railsky.status.failed', 'Fehlgeschlagen') }}
                                    @elseif($actionPlan->status === 'cancelled')
                                        {{ $getTranslation('railsky.status.cancelled', 'Abgebrochen') }}
                                    @elseif($actionPlan->status === 'pending')
                                        {{ $getTranslation('railsky.status.pending', 'Ausstehend') }}
                                    @else
                                        {{ $getTranslation('railsky.labels.not_available', 'N/A') }}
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
            <h3 style="font-size: 18px; font-weight: 500; color: rgb(17 24 39); margin-bottom: 8px;">
                {{ $getTranslation('railsky.messages.no_action_plans', 'Keine Aktionspläne vorhanden') }}
            </h3>
            <p style="color: rgb(107 114 128);">
                {{ $getTranslation('railsky.messages.no_action_plans_desc', 'Für diesen Mitarbeiter sind keine Aktionspläne erfasst.') }}
            </p>
        </div>
    @endif
</div>
