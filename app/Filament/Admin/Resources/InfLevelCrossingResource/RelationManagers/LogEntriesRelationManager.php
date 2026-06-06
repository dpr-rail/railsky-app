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
            \Filament\Schemas\Components\Section::make('Anlage 10/1 – Abnahme')
                ->visible(fn ($get) => $get('entry_type') === InfLevelCrossingLogEntry::TYPE_ACCEPTANCE)
                ->columns(2)
                ->schema([
                    DatePicker::make('acceptance_date')
                        ->label('Abnahmedatum')
                        ->required(fn ($get) => $get('entry_type') === InfLevelCrossingLogEntry::TYPE_ACCEPTANCE),

                    TextInput::make('accepted_by')
                        ->label('Abgenommen von')
                        ->maxLength(255),
                ]),

            // Teil 2: Störung / Wartung
            \Filament\Schemas\Components\Section::make('Anlage 10/2 – Ereignis')
                ->visible(fn ($get) => in_array($get('entry_type'), [
                    InfLevelCrossingLogEntry::TYPE_INCIDENT,
                    InfLevelCrossingLogEntry::TYPE_MAINTENANCE,
                    InfLevelCrossingLogEntry::TYPE_INSPECTION,
                    InfLevelCrossingLogEntry::TYPE_TRAINING,
                ]))
                ->columns(2)
                ->schema([
                    DateTimePicker::make('event_at')
                        ->label('Ereigniszeitpunkt')
                        ->seconds(false),

                    DateTimePicker::make('resolved_at')
                        ->label('Behoben am')
                        ->seconds(false),

                    Textarea::make('description')
                        ->label('Beschreibung')
                        ->rows(3)
                        ->columnSpanFull(),

                    Textarea::make('fault_analysis')
                        ->label('Ursachenanalyse')
                        ->rows(3)
                        ->columnSpanFull(),

                    TextInput::make('confirmed_by')
                        ->label('Bestätigt von')
                        ->maxLength(255),
                ]),

            // Teil 3: Zählwerk-Bedienung
            \Filament\Schemas\Components\Section::make('Anlage 10/3 – Zählwerk-Bedienung')
                ->visible(fn ($get) => $get('entry_type') === InfLevelCrossingLogEntry::TYPE_COUNTER_OP)
                ->columns(2)
                ->schema([
                    DateTimePicker::make('event_at')
                        ->label('Bedienungszeitpunkt')
                        ->seconds(false),

                    TextInput::make('meter_id')
                        ->label('Zählwerk-ID')
                        ->maxLength(50),

                    TextInput::make('train_number')
                        ->label('Zugnummer')
                        ->maxLength(20),

                    Textarea::make('reason')
                        ->label('Grund')
                        ->rows(2),

                    Textarea::make('inspection_notes')
                        ->label('Prüfvermerke')
                        ->rows(2),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('entry_type')
                    ->label('Art')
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
                    ->label('Zeitpunkt')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Beschreibung')
                    ->limit(60)
                    ->tooltip(fn ($state) => $state),

                TextColumn::make('resolved_at')
                    ->label('Behoben')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('offen')
                    ->color(fn ($state) => $state ? 'success' : 'danger'),

                TextColumn::make('confirmed_by')
                    ->label('Bestätigt von')
                    ->toggleable(),
            ])
            ->defaultSort('event_at', 'desc')
            ->filters([
                SelectFilter::make('entry_type')
                    ->label('Art')
                    ->options(InfLevelCrossingLogEntry::typeOptions()),
            ])
            ->actions([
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
