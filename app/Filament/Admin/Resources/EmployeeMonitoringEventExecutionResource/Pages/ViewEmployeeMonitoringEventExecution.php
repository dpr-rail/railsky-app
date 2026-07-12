<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource;
use Filament\Actions;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewEmployeeMonitoringEventExecution extends ViewRecord
{
    protected static string $resource = EmployeeMonitoringEventExecutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(__('railsky.actions.back'))
                ->icon('heroicon-o-arrow-left')
                ->url(fn () => static::getResource()::getUrl('index'))
                ->color('gray'),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.sections.event_information'))
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('railsky.labels.event_name')),
                        TextEntry::make('employeeMonitoring.employee.full_name')
                            ->label(__('railsky.labels.employee')),
                        TextEntry::make('employeeMonitoring.employee.deploymentLocation.name')
                            ->label(__('railsky.labels.deployment_location')),
                        TextEntry::make('window_start_date')
                            ->label(__('railsky.labels.window_start'))
                            ->date('d.m.Y'),
                        TextEntry::make('window_end_date')
                            ->label(__('railsky.labels.window_end'))
                            ->date('d.m.Y'),
                        TextEntry::make('planned_date')
                            ->label(__('railsky.fields.planned_date'))
                            ->date('d.m.Y')
                            ->placeholder('-'),
                    ])
                    ->columns(2),

                Section::make(__('railsky.sections.execution_details'))
                    ->schema([
                        TextEntry::make('status')
                            ->label(__('railsky.fields.status'))
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'completed' => 'success',
                                'in_progress' => 'warning',
                                'cancelled' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'completed' => __('railsky.status.completed'),
                                'in_progress' => __('railsky.status.in_progress'),
                                'cancelled' => __('railsky.status.cancelled'),
                                'allocated' => __('railsky.status.allocated'),
                                'scheduled' => __('railsky.status.scheduled'),
                                default => $state,
                            }),
                        TextEntry::make('executor.full_name')
                            ->label(__('railsky.labels.executor'))
                            ->placeholder('-'),
                        TextEntry::make('executed_at')
                            ->label(__('railsky.labels.executed_at'))
                            ->dateTime('d.m.Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('location')
                            ->label(__('railsky.labels.location'))
                            ->placeholder('-'),
                        TextEntry::make('overall_score')
                            ->label(__('railsky.labels.overall_score'))
                            ->suffix('%')
                            ->placeholder('-')
                            ->visible(fn ($record) => $record->overall_score !== null),
                    ])
                    ->columns(2)
                    ->visible(fn ($record) => $record->executed_at !== null),

                Section::make(__('railsky.sections.evaluation_criteria'))
                    ->schema([
                        RepeatableEntry::make('criteriaResults')
                            ->label('')
                            ->schema([
                                Grid::make(3)
                                    ->schema([
                                        TextEntry::make('criteria_name')
                                            ->label(__('railsky.labels.criterion'))
                                            ->weight('bold'),
                                        TextEntry::make('criteria_type')
                                            ->label(__('railsky.labels.type'))
                                            ->badge()
                                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                                'score' => __('railsky.criterion_types.score'),
                                                'likert' => __('railsky.criterion_types.likert'),
                                                'text' => __('railsky.criterion_types.text'),
                                                'checkbox' => __('railsky.criterion_types.checkbox'),
                                                'checkbox_group' => __('railsky.criterion_types.checkbox_group'),
                                                'select' => __('railsky.criterion_types.select'),
                                                'radio_group' => __('railsky.criterion_types.radio_group'),
                                                'timestamp' => __('railsky.criterion_types.timestamp'),
                                                'signature' => __('railsky.criterion_types.signature'),
                                                'select_with_note' => __('railsky.criterion_types.select_with_note'),
                                                default => $state,
                                            }),
                                        TextEntry::make('value_display')
                                            ->label(__('railsky.labels.value'))
                                            ->state(function ($record) {
                                                return match ($record->criteria_type) {
                                                    'score' => "{$record->score} / {$record->max_score} (".number_format($record->getPercentageScore(), 1).'%)',
                                                    'checkbox' => $record->boolean_value ? '✓ '.__('railsky.labels.yes') : '✗ '.__('railsky.labels.no'),
                                                    'timestamp' => $record->timestamp_value?->format('d.m.Y H:i') ?? '-',
                                                    'checkbox_group', 'select_with_note' => implode(', ', $record->additional_data['selected_options'] ?? []),
                                                    'signature' => '✍️ '.__('railsky.labels.signature_present'),
                                                    default => $record->text_value ?? '-',
                                                };
                                            }),
                                    ]),
                                ImageEntry::make('text_value')
                                    ->label(__('railsky.labels.signature'))
                                    ->disk('local')
                                    ->visible(fn ($record) => $record->criteria_type === 'signature' && $record->text_value)
                                    ->height(100),
                                TextEntry::make('note_value')
                                    ->label(__('railsky.labels.note'))
                                    ->visible(fn ($record) => $record->criteria_type === 'select_with_note' && $record->note_value)
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record) => $record->criteriaResults()->count() > 0)
                    ->collapsible(),

                Section::make(__('railsky.sections.observations_recommendations'))
                    ->schema([
                        TextEntry::make('observations')
                            ->label(__('railsky.labels.observations'))
                            ->markdown()
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('recommendations')
                            ->label(__('railsky.labels.recommendations'))
                            ->markdown()
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('notes')
                            ->label(__('railsky.labels.notes'))
                            ->markdown()
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record) => $record->observations || $record->recommendations || $record->notes)
                    ->collapsible(),
            ]);
    }
}
