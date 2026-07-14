<?php

namespace App\Livewire\Settings;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfLineSection;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
            ->columns([
                TextColumn::make('line.code')->label('Strecke')->searchable()->sortable(),
                TextColumn::make('fromElement.name')->label('Von Betriebsstelle')->searchable(),
                TextColumn::make('toElement.name')->label('Bis Betriebsstelle')->searchable(),
                TextColumn::make('length_km')->label('Länge (km)')->sortable(),
                IconColumn::make('is_single_track')->label('Eingleisig')->boolean(),
            ])
            ->headerActions([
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
