<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use App\Models\Translation;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;

class MonitoringsRelationManager extends RelationManager
{
    protected static string $relationship = 'monitorings';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return Translation::getTranslation('railsky.tabs.employee.monitorings', app()->getLocale(), 'Monitorings');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('monitoringCycle.name')
            ->columns([
                Tables\Columns\TextColumn::make('monitoringCycle.name')
                    ->label(Translation::getTranslation('railsky.labels.monitoring_cycle', app()->getLocale(), 'Monitoring Cycle')),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(Translation::getTranslation('railsky.labels.start_date', app()->getLocale(), 'Start Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(Translation::getTranslation('railsky.labels.end_date', app()->getLocale(), 'End Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('status')
                    ->label(Translation::getTranslation('railsky.labels.status', app()->getLocale(), 'Status')),
                Tables\Columns\TextColumn::make('events_summary')
                    ->label('Events Übersicht')
                    ->html()
                    ->state(function ($record) {
                        $executions = $record->eventExecutions()->get();
                        if ($executions->isEmpty()) {
                            return '<span class="text-gray-400 text-sm">Keine Events</span>';
                        }

                        $total = $executions->count();
                        $completed = $executions->whereNotNull('executed_at')->count();
                        $planned = $executions->whereNotNull('planned_date')->whereNull('executed_at')->count();
                        $initial = $executions->where('status', 'initial')->count();

                        return "
                            <div class='flex items-center space-x-2'>
                                <div class='text-xs font-medium'>$total Events</div>
                                <div class='flex space-x-1'>
                                    <div class='w-3 h-3 bg-green-500 rounded' title='$completed ausgeführt'></div>
                                    <div class='w-3 h-3 bg-orange-500 rounded' title='$planned geplant'></div>
                                    <div class='w-3 h-3 bg-gray-400 rounded' title='$initial initial'></div>
                                </div>
                            </div>
                        ";
                    }),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\Action::make('gantt_chart')
                    ->label('Gantt Chart')
                    ->icon('heroicon-o-chart-bar')
                    ->modalHeading(fn ($record) => 'Gantt Chart: ' . $record->monitoringCycle?->name)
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
