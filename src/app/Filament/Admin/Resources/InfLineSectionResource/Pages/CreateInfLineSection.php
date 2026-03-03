<?php

namespace App\Filament\Admin\Resources\InfLineSectionResource\Pages;

use App\Filament\Admin\Resources\InfLineSectionResource;
use App\Models\InfElement;
use App\Services\InfLineAccessService;
use Filament\Resources\Pages\CreateRecord;

class CreateInfLineSection extends CreateRecord
{
    protected static string $resource = InfLineSectionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Inject active line_id (cannot use InjectsActiveLine trait here because
        // the trait's method would be shadowed by this class method)
        $activeLine = app(InfLineAccessService::class)->getActiveLine();
        if ($activeLine) {
            $data['line_id'] = $activeLine->id;
        }

        // Auto-calculate length_km from the km positions of the two elements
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
