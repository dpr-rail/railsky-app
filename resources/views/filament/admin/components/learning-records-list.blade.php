<div style="overflow-x: auto;">
    <table style="width: 100%; font-size: 12px; border-collapse: collapse;">
        <thead>
            <tr style="border-bottom: 1px solid #e5e7eb; color: #6b7280;">
                <th style="padding: 8px; text-align: left; font-weight: 500;">{{ __('railsky.labels.date') }}</th>
                <th style="padding: 8px; text-align: left; font-weight: 500;">{{ __('railsky.zlb.labels.time') }}</th>
                <th style="padding: 8px; text-align: left; font-weight: 500;">{{ __('railsky.training.labels.trainer') }}</th>
                <th style="padding: 8px; text-align: right; font-weight: 500;">{{ __('railsky.training.labels.duration') }}</th>
                <th style="padding: 8px; text-align: right; font-weight: 500;">{{ __('railsky.training.labels.credited_duration') }}</th>
                <th style="padding: 8px; text-align: center; font-weight: 500;">{{ __('railsky.labels.status') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $record)
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 8px; font-weight: 500; white-space: nowrap;">
                        {{ $record->completed_date->format('d.m.Y') }}
                    </td>
                    <td style="padding: 8px; color: #6b7280; white-space: nowrap;">
                        @if($record->start_time && $record->end_time)
                            {{ \Carbon\Carbon::parse($record->start_time)->format('H:i') }}-{{ \Carbon\Carbon::parse($record->end_time)->format('H:i') }}
                        @else
                            -
                        @endif
                    </td>
                    <td style="padding: 8px;">
                        @if($record->hasInternalTrainer())
                            {{ $record->trainer->full_name ?? '-' }}
                        @elseif($record->hasExternalTrainer())
                            {{ $record->external_trainer_name }}
                            @if($record->external_trainer_company)
                                <span style="color: #9ca3af;">{{ __('railsky.training.labels.external_suffix') }}</span>
                            @endif
                        @else
                            -
                        @endif
                    </td>
                    <td style="padding: 8px; text-align: right; white-space: nowrap;">
                        @if($record->duration_value)
                            {{ number_format($record->duration_value, 1) }} {{ Str::limit($record->duration_unit ?? '', 3) }}
                        @else
                            -
                        @endif
                    </td>
                    <td style="padding: 8px; text-align: right; white-space: nowrap; {{ $record->used_alternative_ratio ? 'color: #2563eb; font-weight: 500;' : '' }}">
                        @if($record->credited_duration)
                            {{ number_format($record->credited_duration, 1) }}
                        @else
                            -
                        @endif
                    </td>
                    <td style="padding: 8px; text-align: center;">
                        @if($record->status === 'confirmed')
                            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: #22c55e;" title="{{ __('railsky.training.status.confirmed') }}"></span>
                        @elseif($record->status === 'pending_confirmation')
                            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: #eab308;" title="{{ __('railsky.training.status.pending_confirmation') }}"></span>
                        @elseif($record->status === 'rejected')
                            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: #ef4444;" title="{{ __('railsky.training.status.rejected') }}"></span>
                        @else
                            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: #9ca3af;"></span>
                        @endif
                    </td>
                </tr>
                @if($record->trainee_notes || $record->shift_name)
                    <tr style="background-color: #f9fafb;">
                        <td colspan="6" style="padding: 4px 8px; color: #6b7280; font-size: 11px;">
                            @if($record->shift_name)<span style="color: #9ca3af;">{{ $record->shift_name }}</span>@endif
                            @if($record->shift_name && $record->trainee_notes) · @endif
                            @if($record->trainee_notes){{ $record->trainee_notes }}@endif
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="6" style="padding: 16px; text-align: center; color: #6b7280;">
                        {{ __('railsky.training.messages.no_learning_records_yet') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
