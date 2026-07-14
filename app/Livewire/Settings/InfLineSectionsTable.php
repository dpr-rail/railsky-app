<?php

namespace App\Livewire\Settings;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfLineSection;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfLineSectionsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Streckenabschnitte';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfLineSection::query()->with(['line', 'fromElement', 'toElement']))
            ->modelLabel('Streckenabschnitt')
            ->pluralModelLabel('Streckenabschnitte')
            ->columns([
                TextColumn::make('line.code')->label('Strecke')->searchable()->sortable(),
                TextColumn::make('fromElement.name')->label('Von Betriebsstelle')->searchable(),
                TextColumn::make('toElement.name')->label('Bis Betriebsstelle')->searchable(),
                TextColumn::make('length_km')->label('Länge (km)')->sortable(),
                IconColumn::make('is_single_track')->label('Eingleisig')->boolean(),
            ])
            ->headerActions([
                Actions\Action::make('generate_from_line')
                    ->label('Abschnitte aus Betriebsstellen erstellen')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->form([
                        Select::make('line_id')
                            ->label('Strecke')
                            ->options(InfLine::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->modalHeading('Abschnitte aus Betriebsstellen erstellen')
                    ->modalDescription('Erstellt für die gewählte Strecke je einen Abschnitt zwischen zwei aufeinanderfolgenden Betriebsstellen, aufsteigend nach Kilometrierung. Bereits vorhandene Abschnitte dieser Strecke werden dabei ersetzt.')
                    ->modalSubmitActionLabel('Abschnitte erstellen')
                    ->action(function (array $data): void {
                        $lineId = (int) $data['line_id'];

                        $stations = InfElement::where('line_id', $lineId)
                            ->whereNotNull('name')
                            ->whereHas('elementType', fn ($query) => $query->where('code', 'operational_point'))
                            ->orderBy('km_from')
                            ->get();

                        if ($stations->count() < 2) {
                            Notification::make()
                                ->warning()
                                ->title('Die Strecke enthält weniger als zwei Betriebsstellen.')
                                ->send();

                            return;
                        }

                        InfLineSection::where('line_id', $lineId)->delete();

                        $sortOrder = 0;

                        foreach ($stations->values()->sliding(2) as $pair) {
                            [$from, $to] = $pair->values()->all();

                            InfLineSection::create([
                                'line_id' => $lineId,
                                'from_element_id' => $from->id,
                                'to_element_id' => $to->id,
                                'is_single_track' => true,
                                'length_km' => ($from->km_from !== null && $to->km_from !== null)
                                    ? round(abs((float) $to->km_from - (float) $from->km_from), 3)
                                    : null,
                                'sort_order' => $sortOrder++,
                            ]);
                        }

                        Notification::make()
                            ->success()
                            ->title("{$sortOrder} Abschnitte aus der Strecke erstellt")
                            ->send();
                    }),

                Actions\CreateAction::make()
                    ->model(InfLineSection::class)
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('line_id')
                ->label('Strecke')
                ->options(InfLine::pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('from_element_id')
                ->label('Von Betriebsstelle')
                ->options(InfElement::whereNotNull('name')->where('name', '<>', '')->pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('to_element_id')
                ->label('Bis Betriebsstelle')
                ->options(InfElement::whereNotNull('name')->where('name', '<>', '')->pluck('name', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('length_km')->label('Länge (km)')->numeric(),
            Toggle::make('is_single_track')->label('Eingleisig')->default(false),
            TextInput::make('sort_order')->label('Sortierung')->numeric()->default(0),
        ];
    }
}
