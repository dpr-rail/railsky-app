<?php

namespace App\Filament\Concerns;

use App\Services\InfLineAccessService;

/**
 * Injects the currently active InfLine ID into form data before create/save.
 * Use on Create and Edit page classes for Resources that require a line_id.
 */
trait InjectsActiveLine
{
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $activeLine = app(InfLineAccessService::class)->getActiveLine();
        if ($activeLine) {
            $data['line_id'] = $activeLine->id;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $activeLine = app(InfLineAccessService::class)->getActiveLine();
        if ($activeLine) {
            $data['line_id'] = $activeLine->id;
        }

        return $data;
    }
}
