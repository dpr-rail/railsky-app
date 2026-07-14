<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\TrainingRouteResource;
use Filament\Actions;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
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
        $modelClass = \App\Models\TrainingRoute::class;

        return $table
            ->query(\App\Models\TrainingRoute::query()->withCount('sections'))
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
                    ->form($this->getFormSchema()),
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
            KeyValue::make('metadata')
                ->label('Zusatzinfos / Lernmaterial')
                ->keyLabel('Attribut')
                ->valueLabel('Wert')
                ->helperText('Z.B. "lernvideo_link" → URL, "lernvideo_dauer_min" → 12')
                ->columnSpanFull(),
        ];
    }
}
