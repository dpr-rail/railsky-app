<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\TrainingRouteResource;
use App\Models\TrainingRoute;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrainingRoutesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Trainingsrouten';
    }

    public function getSectionDescription(): ?string
    {
        return 'Über "Abschnitte verwalten" können je Route die einzelnen Streckenabschnitte hinterlegt werden. '
            .'Über "Standard-Lerneinheiten" die übliche Anzahl je Lerneinheitstyp/Berufserfahrung als Vorlage für Einsatzstellen.';
    }

    public function table(Table $table): Table
    {
        $modelClass = TrainingRoute::class;

        return $table
            ->query(TrainingRoute::query()->withCount('sections'))
            ->modelLabel('Trainingsroute')
            ->pluralModelLabel('Trainingsrouten')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('sections_count')->label('Abschnitte')->badge()->color('gray'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->resourceForm(TrainingRouteResource::class)),
            ])
            ->recordActions([
                Actions\Action::make('manage_sections')
                    ->label('Abschnitte verwalten')
                    ->icon('heroicon-o-list-bullet')
                    ->color('gray')
                    ->url(fn ($record) => TrainingRouteResource::getUrl('edit', ['record' => $record])),
                Actions\Action::make('manage_defaults')
                    ->label('Standard-Lerneinheiten')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('gray')
                    ->modalHeading(fn ($record) => 'Standard-Lerneinheiten: '.$record->name)
                    ->modalContent(fn ($record) => view('filament.modals.training-route-defaults', ['record' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Schließen'),
                Actions\EditAction::make()->form($this->resourceForm(TrainingRouteResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
