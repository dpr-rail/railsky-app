<div style="overflow-x: auto;">
    <table style="width: 100%; font-size: 12px; border-collapse: collapse;">
        <thead>
            <tr style="border-bottom: 1px solid #e5e7eb; color: #6b7280;">
                <th style="padding: 8px; text-align: left; font-weight: 500;">Datum</th>
                <th style="padding: 8px; text-align: left; font-weight: 500;">Abschnitt</th>
                <th style="padding: 8px; text-align: center; font-weight: 500;">Rück</th>
                <th style="padding: 8px; text-align: left; font-weight: 500;">Zug-Nr.</th>
                <th style="padding: 8px; text-align: left; font-weight: 500;">Ausbilder</th>
                <th style="padding: 8px; text-align: center; font-weight: 500;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $record)
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 8px; font-weight: 500; white-space: nowrap;">
                        {{ $record->completed_date->format('d.m.Y') }}
                    </td>
                    <td style="padding: 8px; color: #6b7280; white-space: nowrap;">
                        {{ $record->trainingRouteSection?->name ?? '-' }}
                    </td>
                    <td style="padding: 8px; text-align: center;">
                        @if($record->is_return_trip)
                            <span title="Rückfahrt">↩</span>
                        @else
                            -
                        @endif
                    </td>
                    <td style="padding: 8px; white-space: nowrap;">
                        {{ $record->train_number ?? '-' }}
                    </td>
                    <td style="padding: 8px;">
                        @if($record->hasInternalTrainer())
                            {{ $record->trainer->full_name ?? '-' }}
                        @elseif($record->hasExternalTrainer())
                            {{ $record->external_trainer_name }}
                            @if($record->external_trainer_company)
                                <span style="color: #9ca3af;">(ext.)</span>
                            @endif
                        @else
                            -
                        @endif
                    </td>
                    <td style="padding: 8px; text-align: center;">
                        @if($record->status === 'confirmed')
                            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: #22c55e;" title="Bestätigt"></span>
                        @elseif($record->status === 'pending_confirmation')
                            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: #eab308;" title="Ausstehend"></span>
                        @elseif($record->status === 'rejected')
                            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: #ef4444;" title="Abgelehnt"></span>
                        @else
                            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: #9ca3af;"></span>
                        @endif
                    </td>
                </tr>
                @if($record->trainee_notes)
                    <tr style="background-color: #f9fafb;">
                        <td colspan="6" style="padding: 4px 8px; color: #6b7280; font-size: 11px;">
                            {{ $record->trainee_notes }}
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="6" style="padding: 16px; text-align: center; color: #6b7280;">
                        Noch keine Lerneinträge vorhanden.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
