<?php

namespace App\Forms\Components;

use Filament\Forms\Components\Field;

/**
 * Custom field that renders train path stops as a plain HTML table
 * managed by Alpine.js. State is serialized as a JSON array and synced
 * back to the Filament form via a hidden input + $wire.set().
 */
class StopsTable extends Field
{
    protected string $view = 'filament.forms.components.stops-table';
}
