<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\AuthorityReportSettingResource;
use App\Models\AuthorityReportSetting;
use Filament\Actions;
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
                    ->form($this->resourceForm(AuthorityReportSettingResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(AuthorityReportSettingResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('authority_email');
    }
}
