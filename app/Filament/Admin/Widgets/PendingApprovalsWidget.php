<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Absence;
use App\Models\TimeTracking;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;

class PendingApprovalsWidget extends BaseWidget
{
    protected function getTableHeading(): string|Htmlable|null
    {
        return __('railsky.admin.pending_approvals.heading');
    }

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {

        // Combine absences and time trackings that need approval
        $absences = Absence::whereHas('employee', function ($query) {})
            ->where('status', 'requested')
            ->get()
            ->map(function ($absence) {
                return [
                    'id' => $absence->id,
                    'type' => 'absence',
                    'employee_number' => $absence->employee->employee_number,
                    'employee_name' => $absence->employee->first_name.' '.$absence->employee->last_name,
                    'description' => $absence->type_name.': '.$absence->start_date->format('d.m.Y').' - '.$absence->end_date->format('d.m.Y'),
                    'days' => $absence->days,
                    'submitted_at' => $absence->created_at,
                    'model' => $absence,
                ];
            });

        $timeTrackings = TimeTracking::whereHas('employee', function ($query) {})
            ->where('status', 'completed')
            ->get()
            ->map(function ($timeTracking) {
                return [
                    'id' => $timeTracking->id,
                    'type' => 'time_tracking',
                    'employee_number' => $timeTracking->employee->employee_number,
                    'employee_name' => $timeTracking->employee->first_name.' '.$timeTracking->employee->last_name,
                    'description' => __('railsky.admin.pending_approvals.description_time_tracking', ['date' => $timeTracking->work_date->format('d.m.Y'), 'hours' => $timeTracking->worked_hours]),
                    'days' => null,
                    'submitted_at' => $timeTracking->created_at,
                    'model' => $timeTracking,
                ];
            });

        $combined = $absences->concat($timeTrackings)->sortBy('submitted_at');

        return $table
            ->query(
                TimeTracking::query()->where('id', 0) // Empty query as fallback
            )
            ->columns([
                Tables\Columns\TextColumn::make('employee_number')
                    ->label(t('railsky.admin.pending_approvals.fields.employee_number')),
                Tables\Columns\TextColumn::make('employee_name')
                    ->label(t('railsky.admin.pending_approvals.fields.employee_name')),
                Tables\Columns\BadgeColumn::make('type')
                    ->label(t('railsky.admin.pending_approvals.fields.type'))
                    ->colors([
                        'warning' => 'absence',
                        'info' => 'time_tracking',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'absence' => __('railsky.admin.pending_approvals.types.absence'),
                        'time_tracking' => __('railsky.admin.pending_approvals.types.time_tracking'),
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('description')
                    ->label(t('railsky.admin.pending_approvals.fields.description'))
                    ->wrap(),
                Tables\Columns\TextColumn::make('days')
                    ->label(t('railsky.admin.pending_approvals.fields.days'))
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 1) : '-'),
                Tables\Columns\TextColumn::make('submitted_at')
                    ->label(t('railsky.admin.pending_approvals.fields.submitted_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(t('railsky.admin.pending_approvals.actions.approve'))
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->action(function ($record) {
                        $model = $record['model'];

                        $model->update([
                            'status' => 'approved',
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);

                        $type = $record['type'] === 'absence'
                            ? __('railsky.admin.pending_approvals.types.absence')
                            : __('railsky.admin.pending_approvals.types.time_tracking');

                        Notification::make()
                            ->title(__('railsky.admin.pending_approvals.messages.approved', ['type' => $type]))
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label(t('railsky.admin.pending_approvals.actions.reject'))
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->form([
                        Textarea::make('rejection_reason')
                            ->label(t('railsky.admin.pending_approvals.actions.rejection_reason'))
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        $model = $record['model'];

                        $model->update([
                            'status' => 'rejected',
                            'rejection_reason' => $data['rejection_reason'],
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);

                        $type = $record['type'] === 'absence'
                            ? __('railsky.admin.pending_approvals.types.absence')
                            : __('railsky.admin.pending_approvals.types.time_tracking');

                        Notification::make()
                            ->title(__('railsky.admin.pending_approvals.messages.rejected', ['type' => $type]))
                            ->warning()
                            ->send();
                    }),
            ])
            ->emptyStateHeading(t('railsky.admin.pending_approvals.empty_state.heading'))
            ->emptyStateDescription(t('railsky.admin.pending_approvals.empty_state.description'))
            ->emptyStateIcon('heroicon-o-check-circle')
            ->paginated(false);
    }

    // Override the table data method to provide our custom data
    public function getTableRecords(): Collection
    {

        $absences = Absence::whereHas('employee', function ($query) {})
            ->where('status', 'requested')
            ->get()
            ->map(function ($absence) {
                return [
                    'id' => $absence->id,
                    'type' => 'absence',
                    'employee_number' => $absence->employee->employee_number,
                    'employee_name' => $absence->employee->first_name.' '.$absence->employee->last_name,
                    'description' => $absence->type_name.': '.$absence->start_date->format('d.m.Y').' - '.$absence->end_date->format('d.m.Y'),
                    'days' => $absence->days,
                    'submitted_at' => $absence->created_at,
                    'model' => $absence,
                ];
            });

        $timeTrackings = TimeTracking::whereHas('employee', function ($query) {})
            ->where('status', 'completed')
            ->get()
            ->map(function ($timeTracking) {
                return [
                    'id' => $timeTracking->id,
                    'type' => 'time_tracking',
                    'employee_number' => $timeTracking->employee->employee_number,
                    'employee_name' => $timeTracking->employee->first_name.' '.$timeTracking->employee->last_name,
                    'description' => __('railsky.admin.pending_approvals.description_time_tracking', ['date' => $timeTracking->work_date->format('d.m.Y'), 'hours' => $timeTracking->worked_hours]),
                    'days' => null,
                    'submitted_at' => $timeTracking->created_at,
                    'model' => $timeTracking,
                ];
            });

        return $absences->concat($timeTrackings)->sortBy('submitted_at');
    }
}
