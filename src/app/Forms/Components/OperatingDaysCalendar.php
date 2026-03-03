<?php

namespace App\Forms\Components;

use Filament\Forms\Components\Field;

/**
 * A custom Filament form field that renders an interactive operating-days calendar.
 * The field value is stored as a JSON array of ISO date strings (e.g. ["2026-01-05","2026-01-06"]).
 * Used for: InfTrainPath operating days selection.
 */
class OperatingDaysCalendar extends Field
{
    protected string $view = 'filament.forms.components.operating-days-calendar';
}
