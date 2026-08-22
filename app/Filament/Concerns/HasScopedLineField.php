<?php

namespace App\Filament\Concerns;

use App\Models\InfLine;
use App\Services\InfLineAccessService;
use Closure;
use Filament\Forms\Components\Select;

/**
 * Shared `line_id` field for Infrastructure resources whose forms depend on a
 * selected Strecke (InfLineSectionResource, InfTimetableStopDefaultResource,
 * InfTimetableLocationMessageResource, InfTimetablePriceResource,
 * InfTravelTimeResource).
 *
 * These resources' own pages work within one "active line" at a time (see
 * InfLineAccessService) — there the field is pre-filled and locked, matching
 * the per-line access control those pages enforce. The global settings-page
 * modals for the same models manage records across all lines at once, so
 * there the field stays open for the admin to pick any line.
 *
 * Both call sites share this one field definition instead of duplicating it,
 * so the two contexts can't drift out of sync with each other.
 */
trait HasScopedLineField
{
    protected static function lineIdField(bool $lockToActiveLine, ?Closure $afterStateUpdated = null): Select
    {
        $field = Select::make('line_id')
            ->label(t('railsky.infrastructure.labels.line'))
            ->options(InfLine::active()->pluck('name', 'id'))
            ->searchable()
            ->required()
            ->live()
            ->default(fn () => app(InfLineAccessService::class)->getActiveLine()?->id);

        if ($lockToActiveLine) {
            // Disabled fields aren't submitted by Filament unless explicitly
            // dehydrated, so the default value above still needs this to reach
            // the record on create/save.
            $field->disabled()->dehydrated();
        }

        if ($afterStateUpdated) {
            $field->afterStateUpdated($afterStateUpdated);
        }

        return $field;
    }
}
