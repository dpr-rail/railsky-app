<div style="overflow-x: auto;">
    <table style="width: 100%; font-size: 12px; border-collapse: collapse;">
        <thead>
            <tr style="border-bottom: 1px solid #e5e7eb; color: #6b7280;">
                <th style="padding: 8px; text-align: left; font-weight: 500;">{{ __('railsky.labels.date') }}</th>
                <th style="padding: 8px; text-align: left; font-weight: 500;">{{ __('railsky.training.labels.section') }}</th>
                <th style="padding: 8px; text-align: center; font-weight: 500;">{{ __('railsky.training.labels.return') }}</th>
                <th style="padding: 8px; text-align: left; font-weight: 500;">{{ __('railsky.zlb.labels.train_number') }}</th>
                <th style="padding: 8px; text-align: left; font-weight: 500;">{{ __('railsky.training.labels.trainer') }}</th>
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
                        {{ $record->trainingRouteSection?->name ?? '-' }}
                    </td>
                    <td style="padding: 8px; text-align: center;">
                        @if($record->is_return_trip)
                            <span title="{{ __('railsky.training.labels.return') }}">↩</span>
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
                                <span style="color: #9ca3af;">{{ __('railsky.training.labels.external_suffix') }}</span>
                            @endif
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
                        {{ __('railsky.training.messages.no_learning_records_yet') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
