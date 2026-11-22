<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfDistancePriceBandResource;
use App\Models\InfDistancePriceBand;
use Filament\Actions;
use Filament\Tables\Table;

class InfDistancePriceBandsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return __('railsky.infrastructure.pricing.distance_band.plural');
    }

    public function table(Table $table): Table
    {
        $form = $this->resourceForm(InfDistancePriceBandResource::class);

        return InfDistancePriceBandResource::table($table
            ->query(InfDistancePriceBand::query())
            ->modelLabel(__('railsky.infrastructure.pricing.distance_band.label'))
            ->pluralModelLabel(__('railsky.infrastructure.pricing.distance_band.plural')))
            ->headerActions([Actions\CreateAction::make()->model(InfDistancePriceBand::class)->form($form)->slideOver()])
            ->recordActions([
                Actions\EditAction::make()->form($form)->slideOver(),
                Actions\DeleteAction::make(),
            ]);
    }
}
