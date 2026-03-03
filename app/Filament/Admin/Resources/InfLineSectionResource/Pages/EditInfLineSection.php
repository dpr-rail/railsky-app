<?php

namespace App\Filament\Admin\Resources\InfLineSectionResource\Pages;

use App\Filament\Admin\Resources\InfLineSectionResource;
use App\Models\InfElement;
use App\Services\InfLineAccessService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfLineSection extends EditRecord
{
    protected static string $resource = InfLineSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Inject active line_id
        $activeLine = app(InfLineAccessService::class)->getActiveLine();
        if ($activeLine) {
            $data['line_id'] = $activeLine->id;
        }

        if (! empty($data['from_element_id']) && ! empty($data['to_element_id'])) {
            $from = InfElement::find($data['from_element_id']);
            $to = InfElement::find($data['to_element_id']);
            if ($from?->km_from !== null && $to?->km_from !== null) {
                $data['length_km'] = round(abs((float) $to->km_from - (float) $from->km_from), 3);
            }
        }

        return $data;
    }
}
