<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfChangeFeeRuleResource;
use App\Models\InfChangeFeeRule;
use Filament\Actions;
use Filament\Tables\Table;

class InfChangeFeeRulesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return __('railsky.infrastructure.pricing.change_fee_rule.plural');
    }

    public function table(Table $table): Table
    {
        $form = $this->resourceForm(InfChangeFeeRuleResource::class);

        return InfChangeFeeRuleResource::table($table
            ->query(InfChangeFeeRule::query())
            ->modelLabel(__('railsky.infrastructure.pricing.change_fee_rule.label'))
            ->pluralModelLabel(__('railsky.infrastructure.pricing.change_fee_rule.plural')))
            ->headerActions([Actions\CreateAction::make()->model(InfChangeFeeRule::class)->form($form)->slideOver()])
            ->recordActions([
                Actions\EditAction::make()->form($form)->slideOver(),
                Actions\DeleteAction::make(),
            ]);
    }
}
