<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\ExamTypeResource\Schemas\ExamCertificateLayoutForm;
use App\Models\ExamCertificateLayout;
use App\Models\ExamType;
use Filament\Actions;
use Filament\Forms\Components\Select;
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
            Select::make('exam_type_id')
                ->label('Prüfungstyp')
                ->options(ExamType::pluck('name', 'id'))
                ->searchable()
                ->required(),
            ...ExamCertificateLayoutForm::fields(),
        ];
    }
}
