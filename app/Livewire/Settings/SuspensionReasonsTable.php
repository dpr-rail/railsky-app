<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\SuspensionReasonResource;
use App\Models\SuspensionReason;
use Filament\Actions;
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
        $modelClass = SuspensionReason::class;

        return $table
            ->query(SuspensionReason::query())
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
                    ->form($this->resourceForm(SuspensionReasonResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(SuspensionReasonResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
