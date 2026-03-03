<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource;
use App\Models\Translation;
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
                Section::make(Translation::getTranslation('railsky.sections.event_information', 'Event-Informationen'))
                    ->schema([
                        TextEntry::make('name')
                            ->label(Translation::getTranslation('railsky.fields.event_name', 'Event-Name')),
                        TextEntry::make('employeeMonitoring.employee.full_name')
                            ->label(Translation::getTranslation('railsky.fields.employee', 'Mitarbeiter')),
                        TextEntry::make('employeeMonitoring.employee.deploymentLocation.name')
                            ->label(Translation::getTranslation('railsky.fields.deployment_location', 'Einsatzstelle')),
                        TextEntry::make('window_start_date')
                            ->label(Translation::getTranslation('railsky.fields.window_start', 'Zeitfenster Start'))
                            ->date('d.m.Y'),
                        TextEntry::make('window_end_date')
                            ->label(Translation::getTranslation('railsky.fields.window_end', 'Zeitfenster Ende'))
                            ->date('d.m.Y'),
                        TextEntry::make('planned_date')
                            ->label(Translation::getTranslation('railsky.fields.planned_date', 'Geplantes Datum'))
                            ->date('d.m.Y')
                            ->placeholder('-'),
                    ])
                    ->columns(2),

                Section::make(Translation::getTranslation('railsky.sections.execution_details', 'Durchführungsdetails'))
                    ->schema([
                        TextEntry::make('status')
                            ->label(Translation::getTranslation('railsky.fields.status', 'Status'))
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'completed' => 'success',
                                'in_progress' => 'warning',
                                'cancelled' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'completed' => Translation::getTranslation('railsky.status.completed', 'Abgeschlossen'),
                                'in_progress' => Translation::getTranslation('railsky.status.in_progress', 'In Bearbeitung'),
                                'cancelled' => Translation::getTranslation('railsky.status.cancelled', 'Storniert'),
                                'allocated' => Translation::getTranslation('railsky.status.allocated', 'Zugewiesen'),
                                'scheduled' => Translation::getTranslation('railsky.status.scheduled', 'Geplant'),
                                default => $state,
                            }),
                        TextEntry::make('executor.full_name')
                            ->label(Translation::getTranslation('railsky.fields.executor', 'Durchführender'))
                            ->placeholder('-'),
                        TextEntry::make('executed_at')
                            ->label(Translation::getTranslation('railsky.fields.executed_at', 'Durchgeführt am'))
                            ->dateTime('d.m.Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('location')
                            ->label(Translation::getTranslation('railsky.fields.location', 'Ort'))
                            ->placeholder('-'),
                        TextEntry::make('overall_score')
                            ->label(Translation::getTranslation('railsky.fields.overall_score', 'Gesamtpunktzahl'))
                            ->suffix('%')
                            ->placeholder('-')
                            ->visible(fn ($record) => $record->overall_score !== null),
                    ])
                    ->columns(2)
                    ->visible(fn ($record) => $record->executed_at !== null),

                Section::make(Translation::getTranslation('railsky.sections.evaluation_criteria', 'Bewertungskriterien'))
                    ->schema([
                        RepeatableEntry::make('criteriaResults')
                            ->label('')
                            ->schema([
                                Grid::make(3)
                                    ->schema([
                                        TextEntry::make('criteria_name')
                                            ->label(Translation::getTranslation('railsky.fields.criterion', 'Kriterium'))
                                            ->weight('bold'),
                                        TextEntry::make('criteria_type')
                                            ->label(Translation::getTranslation('railsky.fields.type', 'Typ'))
                                            ->badge()
                                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                                'score' => Translation::getTranslation('railsky.types.score', 'Punkte'),
                                                'likert' => Translation::getTranslation('railsky.types.likert', 'Likert-Skala'),
                                                'text' => Translation::getTranslation('railsky.types.text', 'Text'),
                                                'checkbox' => Translation::getTranslation('railsky.types.checkbox', 'Checkbox'),
                                                'checkbox_group' => Translation::getTranslation('railsky.types.checkbox_group', 'Checkbox-Gruppe'),
                                                'select' => Translation::getTranslation('railsky.types.select', 'Auswahl'),
                                                'radio_group' => Translation::getTranslation('railsky.types.radio_group', 'Radio-Gruppe'),
                                                'timestamp' => Translation::getTranslation('railsky.types.timestamp', 'Zeitstempel'),
                                                'signature' => Translation::getTranslation('railsky.types.signature', 'Unterschrift'),
                                                'select_with_note' => Translation::getTranslation('railsky.types.select_with_note', 'Auswahl mit Bemerkung'),
                                                default => $state,
                                            }),
                                        TextEntry::make('value_display')
                                            ->label(Translation::getTranslation('railsky.fields.value', 'Wert'))
                                            ->state(function ($record) {
                                                return match ($record->criteria_type) {
                                                    'score' => "{$record->score} / {$record->max_score} (".number_format($record->getPercentageScore(), 1).'%)',
                                                    'checkbox' => $record->boolean_value ? '✓ Ja' : '✗ Nein',
                                                    'timestamp' => $record->timestamp_value?->format('d.m.Y H:i') ?? '-',
                                                    'checkbox_group', 'select_with_note' => implode(', ', $record->additional_data['selected_options'] ?? []),
                                                    'signature' => '✍️ Unterschrift vorhanden',
                                                    default => $record->text_value ?? '-',
                                                };
                                            }),
                                    ]),
                                ImageEntry::make('text_value')
                                    ->label(Translation::getTranslation('railsky.fields.signature', 'Unterschrift'))
                                    ->disk('local')
                                    ->visible(fn ($record) => $record->criteria_type === 'signature' && $record->text_value)
                                    ->height(100),
                                TextEntry::make('note_value')
                                    ->label(Translation::getTranslation('railsky.fields.note', 'Bemerkung'))
                                    ->visible(fn ($record) => $record->criteria_type === 'select_with_note' && $record->note_value)
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record) => $record->criteriaResults()->count() > 0)
                    ->collapsible(),

                Section::make(Translation::getTranslation('railsky.sections.observations_recommendations', 'Beobachtungen & Empfehlungen'))
                    ->schema([
                        TextEntry::make('observations')
                            ->label(Translation::getTranslation('railsky.fields.observations', 'Beobachtungen'))
                            ->markdown()
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('recommendations')
                            ->label(Translation::getTranslation('railsky.fields.recommendations', 'Empfehlungen'))
                            ->markdown()
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('notes')
                            ->label(Translation::getTranslation('railsky.fields.notes', 'Notizen'))
                            ->markdown()
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record) => $record->observations || $record->recommendations || $record->notes)
                    ->collapsible(),
            ]);
    }
}
