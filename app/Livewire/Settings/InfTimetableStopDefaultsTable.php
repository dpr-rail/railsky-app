<?php

namespace App\Livewire\Settings;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfStopType;
use App\Models\InfTimetableStopDefault;
use Filament\Actions;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class InfTimetableStopDefaultsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Fahrplan-Halte-Standardwerte';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfTimetableStopDefault::query()->with(['line', 'element', 'stopType']))
            ->modelLabel('Fahrplan-Halte-Standardwert')
            ->pluralModelLabel('Fahrplan-Halte-Standardwerte')
            ->columns([
                TextColumn::make('line.code')->label('Strecke')->searchable()->sortable(),
                TextColumn::make('element.name')->label('Betriebsstelle')->searchable(),
                TextColumn::make('stopType.label_de')->label('Halttyp'),
                TextColumn::make('direction')->label('Richtung')->badge(),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->headerActions([
                Actions\Action::make('manage_stop_defaults')
                    ->label('Defaults für Strecke festlegen')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('gray')
                    ->modalWidth('4xl')
                    ->modalHeading('Halte-Defaults für Strecke festlegen')
                    ->modalDescription('Nach Auswahl der Strecke werden alle ihre Betriebsstellen aufgelistet. Bereits vorhandene Defaults sind vorausgefüllt, für die übrigen Betriebsstellen können neue Defaults gesetzt werden.')
                    ->modalSubmitActionLabel('Speichern')
                    ->form([
                        Select::make('line_id')
                            ->label('Strecke')
                            ->options(InfLine::pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($state, Set $set) => $set(
                                'stop_defaults',
                                $state ? $this->buildStopDefaultRows((int) $state) : []
                            )),

                        Repeater::make('stop_defaults')
                            ->label('Betriebsstellen der Strecke')
                            ->schema([
                                Hidden::make('id'),
                                Hidden::make('element_id'),
                                Hidden::make('station_label'),
                                Placeholder::make('station_display')
                                    ->label('Betriebsstelle')
                                    ->content(fn (Get $get) => $get('station_label')),
                                Select::make('direction')
                                    ->label('Richtung')
                                    ->options(['ascending' => 'Aufsteigend', 'descending' => 'Absteigend', 'both' => 'Beide'])
                                    ->default('both')
                                    ->required(),
                                Select::make('stop_type_id')
                                    ->label('Halttyp')
                                    ->options(InfStopType::whereNotNull('label_de')->pluck('label_de', 'id'))
                                    ->searchable(),
                                Select::make('default_platform')
                                    ->label('Standardgleis')
                                    ->options(fn (Get $get) => InfElement::where('parent_id', (int) $get('element_id'))
                                        ->whereHas('elementType', fn ($query) => $query->where('code', 'track'))
                                        ->orderBy('code')
                                        ->pluck('code', 'code'))
                                    ->searchable(),
                                Toggle::make('is_active')->label('Aktiv')->default(true),
                            ])
                            ->columns(5)
                            ->addable(false)
                            ->reorderable(false)
                            ->deletable(true)
                            ->itemLabel(fn (array $state) => $state['station_label'] ?? null)
                            ->visible(fn (Get $get) => filled($get('line_id')))
                            ->columnSpanFull(),
                    ])
                    ->action(function (array $data): void {
                        $lineId = (int) $data['line_id'];
                        $rows = collect($data['stop_defaults'] ?? []);

                        $keptIds = $rows->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();

                        InfTimetableStopDefault::where('line_id', $lineId)
                            ->when($keptIds !== [], fn ($query) => $query->whereNotIn('id', $keptIds), fn ($query) => $query)
                            ->delete();

                        $created = 0;
                        $updated = 0;

                        foreach ($rows as $row) {
                            $attributes = [
                                'line_id' => $lineId,
                                'element_id' => $row['element_id'],
                                'direction' => $row['direction'] ?? InfTimetableStopDefault::DIRECTION_BOTH,
                                'stop_type_id' => $row['stop_type_id'] ?: null,
                                'default_platform' => $row['default_platform'] ?: null,
                                'is_active' => (bool) ($row['is_active'] ?? true),
                            ];

                            if (blank($row['id'] ?? null)) {
                                // Skip untouched placeholder rows for stations without a default yet.
                                if (blank($attributes['stop_type_id']) && blank($attributes['default_platform'])) {
                                    continue;
                                }

                                InfTimetableStopDefault::create($attributes);
                                $created++;
                            } else {
                                InfTimetableStopDefault::whereKey($row['id'])->update($attributes);
                                $updated++;
                            }
                        }

                        Notification::make()
                            ->success()
                            ->title("Defaults gespeichert ({$created} neu, {$updated} aktualisiert)")
                            ->send();
                    }),

                Actions\CreateAction::make()
                    ->model(InfTimetableStopDefault::class)
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }

    /**
     * One row per existing InfTimetableStopDefault for the line's operational points,
     * plus one blank placeholder row for every operational point without a default yet.
     */
    protected function buildStopDefaultRows(int $lineId): array
    {
        $stations = InfElement::where('line_id', $lineId)
            ->whereHas('elementType', fn ($query) => $query->where('code', 'operational_point'))
            ->orderBy('km_from')
            ->get();

        $existingByElement = InfTimetableStopDefault::where('line_id', $lineId)
            ->get()
            ->groupBy('element_id');

        $rows = [];

        foreach ($stations as $station) {
            $label = trim(($station->code ? "{$station->code} – " : '').$station->name)
                .($station->km_from !== null ? ' (km '.number_format((float) $station->km_from, 3).')' : '');

            /** @var Collection $existing */
            $existing = $existingByElement->get($station->id, collect());

            if ($existing->isEmpty()) {
                $rows[] = [
                    'id' => null,
                    'element_id' => $station->id,
                    'station_label' => $label,
                    'direction' => InfTimetableStopDefault::DIRECTION_BOTH,
                    'stop_type_id' => null,
                    'default_platform' => null,
                    'is_active' => true,
                ];

                continue;
            }

            foreach ($existing as $default) {
                $rows[] = [
                    'id' => $default->id,
                    'element_id' => $station->id,
                    'station_label' => $label,
                    'direction' => $default->direction,
                    'stop_type_id' => $default->stop_type_id,
                    'default_platform' => $default->default_platform,
                    'is_active' => $default->is_active,
                ];
            }
        }

        return $rows;
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('line_id')
                ->label('Strecke')
                ->options(InfLine::where('is_active', true)->pluck('name', 'id'))
                ->searchable()
                ->required()
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('element_id', null)),
            Select::make('element_id')
                ->label('Betriebsstelle')
                ->options(fn (Get $get) => InfElement::where('line_id', (int) $get('line_id'))
                    ->whereHas('elementType', fn ($query) => $query->where('code', 'operational_point'))
                    ->orderBy('km_from')
                    ->pluck('name', 'id'))
                ->searchable()
                ->required()
                ->disabled(fn (Get $get) => blank($get('line_id')))
                ->helperText('Zuerst eine Strecke auswählen.'),
            Select::make('stop_type_id')
                ->label('Halttyp')
                ->options(InfStopType::whereNotNull('label_de')->pluck('label_de', 'id'))
                ->searchable(),
            Select::make('direction')
                ->label('Richtung')
                ->options(['ascending' => 'Aufsteigend', 'descending' => 'Absteigend', 'both' => 'Beide']),
            TextInput::make('default_platform')->label('Standardgleis')->maxLength(10),
            Toggle::make('is_active')->label('Aktiv')->default(true),
            TextInput::make('sort_order')->label('Sortierung')->numeric()->default(0),
        ];
    }
}
