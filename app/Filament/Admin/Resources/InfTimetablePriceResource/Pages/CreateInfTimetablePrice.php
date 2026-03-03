<?php

namespace App\Filament\Admin\Resources\InfTimetablePriceResource\Pages;

use App\Filament\Admin\Resources\InfTimetablePriceResource;
use App\Filament\Concerns\InjectsActiveLine;
use Filament\Resources\Pages\CreateRecord;

class CreateInfTimetablePrice extends CreateRecord
{
    use InjectsActiveLine;

    protected static string $resource = InfTimetablePriceResource::class;
}
