<?php

namespace App\Filament\Admin\Resources\InfInspectionChecklistResource\Pages;

use App\Filament\Admin\Resources\InfInspectionChecklistResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfInspectionChecklist extends EditRecord
{
    protected static string $resource = InfInspectionChecklistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('manage_items')
                ->label(__('railsky.inspection.resources.checklist_item.plural_label'))
                ->icon('heroicon-o-list-bullet')
                ->url(fn () => InfInspectionChecklistResource::getUrl('manage-items', ['record' => $this->record])),
            Actions\DeleteAction::make(),
        ];
    }
}
