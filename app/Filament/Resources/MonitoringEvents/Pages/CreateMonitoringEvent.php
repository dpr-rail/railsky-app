<?php

namespace App\Filament\Resources\MonitoringEvents\Pages;

use App\Filament\Resources\MonitoringEvents\MonitoringEventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMonitoringEvent extends CreateRecord
{
    protected static string $resource = MonitoringEventResource::class;
}
