<?php

namespace App\Observers;

use App\Models\InfElement;
use App\Models\InfLevelCrossing;

class InfElementObserver
{
    /**
     * When a new InfElement of type "level_crossing" is created,
     * automatically create a linked InfLevelCrossing record.
     */
    public function created(InfElement $element): void
    {
        if ($element->elementType?->code !== 'level_crossing') {
            return;
        }

        // Avoid duplicate if one already exists for this element
        if (InfLevelCrossing::where('inf_element_id', $element->id)->exists()) {
            return;
        }

        InfLevelCrossing::create([
            'inf_line_id' => $element->line_id,
            'inf_element_id' => $element->id,
            'bu_number' => $element->code,
            'designation' => $element->name,
            'km_position' => $element->km_from ?? 0,
            'road_type' => 'sonstiger',
            'technical_security' => 'ntg',
            'is_active' => $element->state === 'operational',
        ]);
    }

    /**
     * Keep km_position and name in sync when the InfElement changes.
     */
    public function updated(InfElement $element): void
    {
        if ($element->elementType?->code !== 'level_crossing') {
            return;
        }

        $bu = InfLevelCrossing::where('inf_element_id', $element->id)->first();
        if (! $bu) {
            return;
        }

        $changes = [];

        if ($element->wasChanged('km_from') && $element->km_from !== null) {
            $changes['km_position'] = $element->km_from;
        }
        if ($element->wasChanged('name')) {
            $changes['designation'] = $element->name;
        }
        if ($element->wasChanged('state')) {
            $changes['is_active'] = $element->state === 'operational';
        }

        if (! empty($changes)) {
            $bu->updateQuietly($changes);
        }
    }
}
