<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use App\Models\EmployeeMonitoring;
use App\Models\MonitoringEvent;
use App\Models\MonitoringEventType;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use BackedEnum;

class ManageEmployeeMonitoringEvents extends ManageRelatedRecords
{
    protected static string $resource = EmployeeMonitoringResource::class;

    protected static string $relationship = 'eventExecutions';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    public function getTitle(): string
    {
        return "Manage Events for {$this->getOwnerRecord()->employee->first_name} {$this->getOwnerRecord()->employee->last_name}";
    }

    public static function getNavigationLabel(): string
    {
        return 'Events';
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('window_start_date')
                    ->label('Window Start')
                    ->date()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('window_end_date')
                    ->label('Window End')
                    ->date()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('event_type')
                    ->label('Event Type')
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Event Name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'scheduled' => 'gray',
                        'in_progress' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        'overdue' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('planned_date')
                    ->label('Planned Date')
                    ->date()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('score')
                    ->label('Score')
                    ->numeric(decimalPlaces: 1)
                    ->placeholder('-'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'scheduled' => 'Scheduled',
                        'in_progress' => 'In Progress',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                        'overdue' => 'Overdue',
                    ]),
                Tables\Filters\SelectFilter::make('event_type')
                    ->label('Event Type'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->label('Add Event')
                    ->form([
                        Forms\Components\Select::make('monitoring_event_id')
                            ->label('Event Template')
                            ->options(function () {
                                return MonitoringEvent::where('monitoring_cycle_id', $this->getOwnerRecord()->monitoring_cycle_id)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    $event = MonitoringEvent::find($state);
                                    if ($event) {
                                        $set('event_type', $event->eventType->name ?? '');
                                        $set('name', $event->name);

                                        // Calculate planned date
                                        $ownerRecord = $this->getOwnerRecord();
                                        $startDate = \Carbon\Carbon::parse($ownerRecord->start_date);
                                        $endDate = \Carbon\Carbon::parse($ownerRecord->end_date);
                                        $plannedDate = $event->calculateDueDate($startDate, $endDate);

                                        if ($plannedDate) {
                                            $set('due_date', $plannedDate->format('Y-m-d'));
                                        }
                                    }
                                }
                            }),
                        Forms\Components\TextInput::make('event_type')
                            ->label('Event Type')
                            ->disabled(),
                        Forms\Components\TextInput::make('name')
                            ->label('Event Name')
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Due Date')
                            ->required(),
                        Forms\Components\DatePicker::make('window_start_date')
                            ->label('Window Start Date'),
                        Forms\Components\DatePicker::make('window_end_date')
                            ->label('Window End Date'),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'scheduled' => 'Scheduled',
                                'in_progress' => 'In Progress',
                                'completed' => 'Completed',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('scheduled'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->rows(3),
                    ])
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['employee_monitoring_id'] = $this->getOwnerRecord()->id;
                        return $data;
                    }),
            ])
            ->actions([
                Actions\EditAction::make()
                    ->form([
                        Forms\Components\TextInput::make('name')
                            ->label('Event Name')
                            ->required(),
                        Forms\Components\TextInput::make('event_type')
                            ->label('Event Type')
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Due Date')
                            ->required(),
                        Forms\Components\DatePicker::make('window_start_date')
                            ->label('Window Start Date'),
                        Forms\Components\DatePicker::make('window_end_date')
                            ->label('Window End Date'),
                        Forms\Components\DateTimePicker::make('planned_date')
                            ->label('Planned Date')
                            ->visible(fn ($get) => in_array($get('status'), ['completed', 'in_progress'])),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'scheduled' => 'Scheduled',
                                'in_progress' => 'In Progress',
                                'completed' => 'Completed',
                                'cancelled' => 'Cancelled',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('score')
                            ->label('Score')
                            ->numeric()
                            ->step(0.1)
                            ->visible(fn ($get) => $get('status') === 'completed'),
                        Forms\Components\Textarea::make('observations')
                            ->label('Observations')
                            ->rows(4)
                            ->visible(fn ($get) => in_array($get('status'), ['completed', 'in_progress'])),
                        Forms\Components\Textarea::make('recommendations')
                            ->label('Recommendations')
                            ->rows(3)
                            ->visible(fn ($get) => $get('status') === 'completed'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->rows(3),
                    ]),
                Actions\Action::make('substitute')
                    ->label('Substitute Event')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->form([
                        Forms\Components\Select::make('new_monitoring_event_id')
                            ->label('New Event Template')
                            ->options(function () {
                                return MonitoringEvent::where('monitoring_cycle_id', $this->getOwnerRecord()->monitoring_cycle_id)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->required(),
                        Forms\Components\Textarea::make('substitution_reason')
                            ->label('Reason for Substitution')
                            ->required()
                            ->placeholder('e.g., Employee acquired new competency B'),
                    ])
                    ->action(function (array $data, $record) {
                        $newEvent = MonitoringEvent::find($data['new_monitoring_event_id']);

                        // Update the event execution
                        $record->update([
                            'monitoring_event_id' => $newEvent->id,
                            'event_type' => $newEvent->eventType->name ?? '',
                            'name' => $newEvent->name,
                            'notes' => ($record->notes ?? '') . "\n\n--- Event Substituted ---\n" .
                                      "Reason: " . $data['substitution_reason'] . "\n" .
                                      "Date: " . now()->format('Y-m-d H:i:s')
                        ]);
                    })
                    ->visible(fn ($record) => !in_array($record->status, ['completed', 'in_progress'])),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('view_timeline')
                ->label('Timeline anzeigen')
                ->icon('heroicon-o-chart-bar')
                ->color('info')
                ->url(fn (): string => static::getResource()::getUrl('timeline', ['record' => $this->getOwnerRecord()->id])),
            Actions\Action::make('back')
                ->label('Back to Monitoring')
                ->url(fn (): string => static::getResource()::getUrl('view', ['record' => $this->getOwnerRecord()->id])),
        ];
    }
}