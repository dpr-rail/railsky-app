<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\DeploymentLocationResource;
use App\Models\DeploymentLocation;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeploymentLocationsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Einsatzstellen';
    }

    public function getSectionDescription(): ?string
    {
        return 'Über "Anforderungen verwalten" werden je Einsatzstelle die erforderlichen Strecken/Orte und der Lernumfang je Berufserfahrung und Lerntyp festgelegt.';
    }

    public function table(Table $table): Table
    {
        $modelClass = DeploymentLocation::class;

        return $table
            ->query(DeploymentLocation::query())
            ->modelLabel('Einsatzstelle')
            ->pluralModelLabel('Einsatzstellen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('operationalDivision.name')->label('Betriebsteil')->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->resourceForm(DeploymentLocationResource::class)),
            ])
            ->recordActions([
                Actions\Action::make('manage_requirements')
                    ->label('Anforderungen verwalten')
                    ->icon('heroicon-o-academic-cap')
                    ->color('gray')
                    ->url(fn ($record) => DeploymentLocationResource::getUrl('view', ['record' => $record])),
                Actions\EditAction::make()->form($this->resourceForm(DeploymentLocationResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
