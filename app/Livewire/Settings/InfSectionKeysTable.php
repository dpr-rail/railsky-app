<?php

namespace App\Livewire\Settings;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfLineSection;
use App\Models\InfSectionKey;
use Filament\Actions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfSectionKeysTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Streckenabschnitt-Schlüssel';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfSectionKey::query()->with(['line', 'homeStation']))
            ->modelLabel('Streckenabschnitt-Schlüssel')
            ->pluralModelLabel('Streckenabschnitt-Schlüssel')
            ->columns([
                TextColumn::make('line.code')->label('Strecke')->searchable()->sortable(),
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('homeStation.name')->label('Heimatbahnhof')->searchable(),
                TextColumn::make('line_sections_count')->label('Abschnitte')->counts('lineSections'),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfSectionKey::class)
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('line_id')
                ->label('Strecke')
                ->options(InfLine::pluck('name', 'id'))
                ->searchable()
                ->required()
                ->live()
                ->afterStateUpdated(fn (callable $set) => $set('lineSections', [])),
            TextInput::make('code')->label('Code')->required()->maxLength(50),
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            Select::make('home_station_element_id')
                ->label('Heimatbahnhof')
                ->options(fn (Get $get) => InfElement::where('line_id', (int) $get('line_id'))
                    ->whereHas('elementType', fn ($query) => $query->where('code', 'operational_point'))
                    ->orderBy('km_from')
                    ->pluck('name', 'id'))
                ->searchable()
                ->required()
                ->disabled(fn (Get $get) => blank($get('line_id')))
                ->helperText('Zuerst eine Strecke auswählen.'),
            Toggle::make('is_active')->label('Aktiv')->default(true),
            CheckboxList::make('lineSections')
                ->label('Zulässig für Streckenabschnitte')
                ->relationship('lineSections', 'id')
                ->options(fn (Get $get) => $get('line_id')
                    ? InfLineSection::where('line_id', $get('line_id'))
                        ->with(['fromElement', 'toElement'])
                        ->orderBy('sort_order')
                        ->get()
                        ->mapWithKeys(fn ($s) => [
                            $s->id => ($s->fromElement?->name ?? '?').' → '.($s->toElement?->name ?? '?')
                                .($s->is_single_track ? ' [Eingleisig]' : ''),
                        ])
                    : [])
                ->columnSpanFull()
                ->columns(2),
        ];
    }
}
