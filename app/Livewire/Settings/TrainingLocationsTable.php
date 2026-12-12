<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\TrainingLocationResource;
use App\Models\TrainingLocation;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrainingLocationsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Trainingsorte';
    }

    public function getSectionDescription(): ?string
    {
        return 'Über "Standard-Lerneinheiten" die übliche Anzahl je Lerneinheitstyp/Berufserfahrung als Vorlage für Einsatzstellen.';
    }

    public function table(Table $table): Table
    {
        $modelClass = TrainingLocation::class;

        return $table
            ->query(TrainingLocation::query())
            ->modelLabel('Trainingsort')
            ->pluralModelLabel('Trainingsorte')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->resourceForm(TrainingLocationResource::class)),
            ])
            ->recordActions([
                Actions\Action::make('manage_defaults')
                    ->label('Standard-Lerneinheiten')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('gray')
                    ->modalHeading(fn ($record) => 'Standard-Lerneinheiten: '.$record->name)
                    ->modalContent(fn ($record) => view('filament.modals.training-location-defaults', ['record' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Schließen'),
                Actions\EditAction::make()->form($this->resourceForm(TrainingLocationResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
