<?php

namespace App\Livewire\Settings;

use App\Models\ExamCertificateLayout;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExamCertificatesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Bescheinigungslayouts';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ExamCertificateLayout::query())
            ->modelLabel('Bescheinigungslayout')
            ->pluralModelLabel('Bescheinigungslayouts')
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('examType.name')->label('Prüfungstyp')->sortable(),
                IconColumn::make('is_default')->label('Standard')->boolean(),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(ExamCertificateLayout::class)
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
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('description')->label('Beschreibung')->maxLength(500),
            Toggle::make('is_default')->label('Standard-Layout'),
            Toggle::make('is_active')->label('Aktiv')->default(true),
        ];
    }
}
