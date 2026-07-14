<?php

namespace App\Livewire\Settings;

use App\Models\AuthorityReportSetting;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AuthorityReportSettingsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Behördenmeldungseinstellungen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(AuthorityReportSetting::query())
            ->modelLabel('Behördenmeldungseinstellung')
            ->pluralModelLabel('Behördenmeldungseinstellungen')
            ->columns([
                TextColumn::make('authority_email')->label('Behörden-E-Mail')->searchable()->sortable(),
                TextColumn::make('contact_person_last_name')->label('Ansprechpartner')->sortable()
                    ->formatStateUsing(fn ($record) => trim(($record->contact_person_first_name ?? '').' '.($record->contact_person_last_name ?? ''))),
                TextColumn::make('competence_check_interval_months')->label('Prüfintervall (Monate)')->sortable(),
                TextColumn::make('retention_period_years')->label('Aufbewahrung (Jahre)')->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(AuthorityReportSetting::class)
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('authority_email');
    }

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('authority_email')->label('Behörden-E-Mail')->email()->required()->maxLength(255),
            TextInput::make('contact_person_first_name')->label('Vorname Ansprechpartner')->maxLength(100),
            TextInput::make('contact_person_last_name')->label('Nachname Ansprechpartner')->maxLength(100),
            TextInput::make('contact_person_phone')->label('Telefon')->maxLength(50),
            TextInput::make('contact_person_email')->label('E-Mail Ansprechpartner')->email()->maxLength(255),
            TextInput::make('competence_check_interval_months')->label('Kompetenzprüfintervall (Monate)')->numeric()->default(12),
            TextInput::make('retention_period_years')->label('Aufbewahrungsdauer (Jahre)')->numeric()->default(10),
        ];
    }
}
