<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MonitoringsRelationManager extends RelationManager
{
    protected static string $relationship = 'monitorings';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.tabs.employee.monitorings');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('monitoringCycle.name')
            ->columns([
                Tables\Columns\TextColumn::make('monitoringCycle.name')
                    ->label(__('railsky.labels.monitoring_cycle')),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(__('railsky.labels.start_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(__('railsky.labels.end_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('railsky.labels.status')),
                Tables\Columns\TextColumn::make('events_summary')
                    ->label(__('railsky.labels.events_summary'))
                    ->html()
                    ->state(function ($record) {
                        $executions = $record->eventExecutions()->get();
                        if ($executions->isEmpty()) {
                            return '<span class="text-gray-400 text-sm">'.__('railsky.messages.no_events').'</span>';
                        }

                        $total = $executions->count();
                        $completed = $executions->whereNotNull('executed_at')->count();
                        $planned = $executions->whereNotNull('planned_date')->whereNull('executed_at')->count();
                        $initial = $executions->where('status', 'initial')->count();

                        $completedLabel = __('railsky.labels.executed');
                        $plannedLabel = __('railsky.labels.planned');
                        $initialLabel = __('railsky.labels.initial');
                        $eventsLabel = __('railsky.labels.events');

                        return "
                            <div class='flex items-center space-x-2'>
                                <div class='text-xs font-medium'>$total $eventsLabel</div>
                                <div class='flex space-x-1'>
                                    <div class='w-3 h-3 bg-green-500 rounded' title='$completed $completedLabel'></div>
                                    <div class='w-3 h-3 bg-orange-500 rounded' title='$planned $plannedLabel'></div>
                                    <div class='w-3 h-3 bg-gray-400 rounded' title='$initial $initialLabel'></div>
                                </div>
                            </div>
                        ";
                    }),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\Action::make('gantt_chart')
                    ->label(__('railsky.actions.gantt_chart'))
                    ->icon('heroicon-o-chart-bar')
                    ->modalHeading(fn ($record) => __('railsky.pages.gantt_chart.modal_heading', ['name' => $record->monitoringCycle?->name]))
                    ->modalContent(function ($record) {
                        $executions = $record->eventExecutions()
                            ->orderBy('due_date')
                            ->get();

                        if ($executions->isEmpty()) {
                            return view('filament.modals.empty-gantt');
                        }

                        $events = $executions->map(function ($execution) {
                            return [
                                'event' => (object) [
                                    'name' => $execution->name,
                                    'status' => $execution->status,
                                    'event_type' => $execution->event_type,
                                    'planned_date' => $execution->planned_date,
                                    'executed_at' => $execution->executed_at,
                                ],
                                'dueDate' => \Carbon\Carbon::parse($execution->due_date),
                                'windowStart' => \Carbon\Carbon::parse($execution->window_start_date),
                                'windowEnd' => \Carbon\Carbon::parse($execution->window_end_date),
                            ];
                        });

                        return view('filament.modals.monitoring-gantt', [
                            'events' => $events,
                            'record' => $record,
                        ]);
                    })
                    ->modalWidth('7xl')
                    ->modalCancelAction(false)
                    ->modalSubmitAction(false),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('monitoringCycle'));
    }
}
