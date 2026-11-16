<?php

namespace App\Filament\Admin\Resources\InfChangeFeeRuleResource\Pages;

use App\Filament\Admin\Resources\InfChangeFeeRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfChangeFeeRule extends EditRecord
{
    protected static string $resource = InfChangeFeeRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
