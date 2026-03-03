<?php

namespace App\Filament\Admin\Resources\InfSectionKeyResource\Pages;

use App\Filament\Admin\Resources\InfSectionKeyResource;
use App\Filament\Concerns\InjectsActiveLine;
use Filament\Resources\Pages\CreateRecord;

class CreateInfSectionKey extends CreateRecord
{
    use InjectsActiveLine;

    protected static string $resource = InfSectionKeyResource::class;
}
