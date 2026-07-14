<?php

namespace App\Livewire\Settings;

use App\Models\OperationalDivision;
use Filament\Actions;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OperationalDivisionsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return __('railsky.resources.operational_division.navigation_label') ?: 'Betriebsteile';
    }

    public function getSectionDescription(): ?string
    {
        return 'Betriebsteile und organisatorische Einheiten des Mandanten.';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(OperationalDivision::query()->where('type', 'evu'))
            ->modelLabel('Betriebsteil')
            ->pluralModelLabel('Betriebsteile')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                IconColumn::make('is_primary')->label('Primär')->boolean(),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(OperationalDivision::class)
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('name');
    }

    protected function getFormSchema(): array
    {
        return [
            Hidden::make('type')->default('evu'),
            TextInput::make('code')->label('Code')->required()->maxLength(20),
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('city')->label('Ort')->maxLength(100),
            Toggle::make('is_primary')->label('Primärer Betriebsteil'),
        ];
    }
}
