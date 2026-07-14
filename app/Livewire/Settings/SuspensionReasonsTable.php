<?php

namespace App\Livewire\Settings;

use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SuspensionReasonsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Sperrgründe';
    }

    public function table(Table $table): Table
    {
        $modelClass = \App\Models\SuspensionReason::class;

        return $table
            ->query(\App\Models\SuspensionReason::query())
            ->modelLabel('Sperrgrund')
            ->pluralModelLabel('Sperrgründe')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('default_duration_days')->label('Standard-Dauer (Tage)')->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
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
            TextInput::make('code')->label('Code')->required()->maxLength(50),
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('default_duration_days')->label('Standard-Dauer (Tage)')->numeric(),
        ];
    }
}
