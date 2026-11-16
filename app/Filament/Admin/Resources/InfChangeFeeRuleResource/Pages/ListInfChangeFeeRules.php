<?php

namespace App\Filament\Admin\Resources\InfChangeFeeRuleResource\Pages;

use App\Filament\Admin\Resources\InfChangeFeeRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfChangeFeeRules extends ListRecords
{
    protected static string $resource = InfChangeFeeRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
