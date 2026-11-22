<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfTariffResource;
use App\Models\InfTariff;
use Filament\Actions;
use Filament\Tables\Table;

class InfTariffsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return __('railsky.infrastructure.pricing.tariff.plural');
    }

    public function table(Table $table): Table
    {
        $form = $this->resourceForm(InfTariffResource::class);

        return InfTariffResource::table($table
            ->query(InfTariff::query())
            ->modelLabel(__('railsky.infrastructure.pricing.tariff.label'))
            ->pluralModelLabel(__('railsky.infrastructure.pricing.tariff.plural')))
            ->headerActions([Actions\CreateAction::make()->model(InfTariff::class)->form($form)->slideOver()])
            ->recordActions([
                Actions\EditAction::make()->form($form)->slideOver(),
                Actions\DeleteAction::make(),
            ]);
    }
}
