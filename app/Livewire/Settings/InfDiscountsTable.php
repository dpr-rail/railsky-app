<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfDiscountResource;
use App\Models\InfDiscount;
use Filament\Actions;
use Filament\Tables\Table;

class InfDiscountsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return __('railsky.infrastructure.pricing.discount.plural');
    }

    public function table(Table $table): Table
    {
        $form = $this->resourceForm(InfDiscountResource::class);

        return InfDiscountResource::table($table
            ->query(InfDiscount::query())
            ->modelLabel(__('railsky.infrastructure.pricing.discount.label'))
            ->pluralModelLabel(__('railsky.infrastructure.pricing.discount.plural')))
            ->headerActions([Actions\CreateAction::make()->model(InfDiscount::class)->form($form)->slideOver()])
            ->recordActions([
                Actions\EditAction::make()->form($form)->slideOver(),
                Actions\DeleteAction::make(),
            ]);
    }
}
