<?php

namespace App\Livewire\Settings;

use Filament\Actions;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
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
        $modelClass = \App\Models\TrainingLocation::class;

        return $table
            ->query(\App\Models\TrainingLocation::query())
            ->modelLabel('Trainingsort')
            ->pluralModelLabel('Trainingsorte')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->getFormSchema()),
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
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('code')->label('Code')->required()->maxLength(50),
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('address')->label('Adresse')->maxLength(500),
            KeyValue::make('metadata')
                ->label('Zusatzinfos / Lernmaterial')
                ->keyLabel('Attribut')
                ->valueLabel('Wert')
                ->helperText('Z.B. "lernvideo_link" → URL, "lernvideo_dauer_min" → 12')
                ->columnSpanFull(),
        ];
    }
}
