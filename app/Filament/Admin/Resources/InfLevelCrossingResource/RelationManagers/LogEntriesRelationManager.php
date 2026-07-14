<?php

namespace App\Filament\Admin\Resources\InfLevelCrossingResource\RelationManagers;

use App\Models\InfLevelCrossingLogEntry;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LogEntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'logEntries';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('railsky.infrastructure.level_crossing.tabs.log_entries');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('entry_type')
                ->label(__('railsky.infrastructure.level_crossing.fields.entry_type'))
                ->options(InfLevelCrossingLogEntry::typeOptions())
                ->required()
                ->live(),

            // Teil 1: Abnahme
            \Filament\Schemas\Components\Section::make(__('railsky.infrastructure.level_crossing.sections.log_acceptance'))
                ->visible(fn ($get) => $get('entry_type') === InfLevelCrossingLogEntry::TYPE_ACCEPTANCE)
                ->columns(2)
                ->schema([
                    DatePicker::make('acceptance_date')
                        ->label(__('railsky.infrastructure.level_crossing.fields.acceptance_date'))
                        ->required(fn ($get) => $get('entry_type') === InfLevelCrossingLogEntry::TYPE_ACCEPTANCE),

                    TextInput::make('accepted_by')
                        ->label(__('railsky.infrastructure.level_crossing.fields.accepted_by'))
                        ->maxLength(255),
                ]),

            // Teil 2: Störung / Wartung
            \Filament\Schemas\Components\Section::make(__('railsky.infrastructure.level_crossing.sections.log_event'))
                ->visible(fn ($get) => in_array($get('entry_type'), [
                    InfLevelCrossingLogEntry::TYPE_INCIDENT,
                    InfLevelCrossingLogEntry::TYPE_MAINTENANCE,
                    InfLevelCrossingLogEntry::TYPE_INSPECTION,
                    InfLevelCrossingLogEntry::TYPE_TRAINING,
                ]))
                ->columns(2)
                ->schema([
                    DateTimePicker::make('event_at')
                        ->label(__('railsky.infrastructure.level_crossing.fields.event_at'))
                        ->seconds(false),

                    DateTimePicker::make('resolved_at')
                        ->label(__('railsky.infrastructure.level_crossing.fields.resolved_at'))
                        ->seconds(false),

                    Textarea::make('description')
                        ->label(__('railsky.infrastructure.level_crossing.fields.description'))
                        ->rows(3)
                        ->columnSpanFull(),

                    Textarea::make('fault_analysis')
                        ->label(__('railsky.infrastructure.level_crossing.fields.fault_analysis'))
                        ->rows(3)
                        ->columnSpanFull(),

                    TextInput::make('confirmed_by')
                        ->label(__('railsky.infrastructure.level_crossing.fields.confirmed_by'))
                        ->maxLength(255),
                ]),

            // Teil 3: Zählwerk-Bedienung
            \Filament\Schemas\Components\Section::make(__('railsky.infrastructure.level_crossing.sections.log_counter_op'))
                ->visible(fn ($get) => $get('entry_type') === InfLevelCrossingLogEntry::TYPE_COUNTER_OP)
                ->columns(2)
                ->schema([
                    DateTimePicker::make('event_at')
                        ->label(__('railsky.infrastructure.level_crossing.fields.operation_at'))
                        ->seconds(false),

                    TextInput::make('meter_id')
                        ->label(__('railsky.infrastructure.level_crossing.fields.meter_id'))
                        ->maxLength(50),

                    TextInput::make('train_number')
                        ->label(__('railsky.infrastructure.level_crossing.fields.train_number'))
                        ->maxLength(20),

                    Textarea::make('reason')
                        ->label(__('railsky.infrastructure.level_crossing.fields.reason'))
                        ->rows(2),

                    Textarea::make('inspection_notes')
                        ->label(__('railsky.infrastructure.level_crossing.fields.inspection_notes'))
                        ->rows(2),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('entry_type')
                    ->label(__('railsky.labels.type'))
                    ->formatStateUsing(fn ($state) => InfLevelCrossingLogEntry::typeOptions()[$state] ?? $state)
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'incident' => 'danger',
                        'maintenance' => 'warning',
                        'acceptance' => 'success',
                        'inspection' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('event_at')
                    ->label(__('railsky.labels.timestamp'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),

                TextColumn::make('description')
                    ->label(__('railsky.infrastructure.level_crossing.fields.description'))
                    ->limit(60)
                    ->tooltip(fn ($state) => $state),

                TextColumn::make('resolved_at')
                    ->label(__('railsky.infrastructure.level_crossing.labels.resolved_short'))
                    ->dateTime('d.m.Y H:i')
                    ->placeholder(__('railsky.infrastructure.level_crossing.labels.still_open'))
                    ->color(fn ($state) => $state ? 'success' : 'danger'),

                TextColumn::make('confirmed_by')
                    ->label(__('railsky.infrastructure.level_crossing.fields.confirmed_by'))
                    ->toggleable(),
            ])
            ->defaultSort('event_at', 'desc')
            ->filters([
                SelectFilter::make('entry_type')
                    ->label(__('railsky.labels.type'))
                    ->options(InfLevelCrossingLogEntry::typeOptions()),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->headerActions([
                Actions\CreateAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
