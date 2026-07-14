<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfSectionKeyResource;
use App\Filament\Admin\Resources\ZlbConfigurationResource;
use App\Models\InfLine;
use App\Models\ZlbConfiguration;
use App\Services\InfLineAccessService;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ZlbConfigurationsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Zugleitbetrieb-Konfigurationen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ZlbConfiguration::query()->with('infLine'))
            ->modelLabel('Zugleitbetrieb-Konfiguration')
            ->pluralModelLabel('Zugleitbetrieb-Konfigurationen')
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('infLine.code')->label('Strecke')->sortable(),
                TextColumn::make('zugleiter_standort')->label('Zugführerstandort'),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(ZlbConfiguration::class)
                    ->form($this->getFormSchema())
                    ->visible(fn () => ZlbConfigurationResource\Pages\ListZlbConfigurations::lineWithoutConfigurationExists()),
            ])
            ->recordActions([
                Actions\Action::make('stations')
                    ->label('Stationen & Meldungen')
                    ->icon('heroicon-o-map-pin')
                    ->color('info')
                    ->url(fn (ZlbConfiguration $record) => ZlbConfigurationResource\Pages\EditZlbConfiguration::getUrl(['record' => $record])),
                Actions\Action::make('section_keys')
                    ->label('Streckenabschnittschlüssel')
                    ->icon('heroicon-o-key')
                    ->color('gray')
                    ->disabled(fn (ZlbConfiguration $record) => blank($record->inf_line_id))
                    ->action(function (ZlbConfiguration $record) {
                        if ($record->infLine) {
                            app(InfLineAccessService::class)->setActiveLine($record->infLine);
                        }

                        return redirect(InfSectionKeyResource::getUrl('index'));
                    }),
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('name');
    }

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            Select::make('inf_line_id')
                ->label('Strecke')
                ->options(InfLine::pluck('name', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('zugleiter_standort')->label('Zugführerstandort')->maxLength(255),
            Toggle::make('is_active')->label('Aktiv')->default(true),
        ];
    }
}
