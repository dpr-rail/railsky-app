<?php

namespace App\Observers;

use App\Models\InfLevelCrossing;

class InfLevelCrossingObserver
{
    /**
     * Renumber all BÜ of the affected line whenever a record is saved.
     * We only renumber when km_position or line assignment changes, or on first create.
     */
    public function saved(InfLevelCrossing $crossing): void
    {
        if (
            $crossing->wasRecentlyCreated ||
            $crossing->wasChanged(['km_position', 'inf_line_id'])
        ) {
            InfLevelCrossing::renumberForLine($crossing->inf_line_id);
        }
    }

    /** After soft-delete: renumber remaining BÜ of the line. */
    public function deleted(InfLevelCrossing $crossing): void
    {
        InfLevelCrossing::renumberForLine($crossing->inf_line_id);
    }

    /** After restore: reinsert into sequence. */
    public function restored(InfLevelCrossing $crossing): void
    {
        InfLevelCrossing::renumberForLine($crossing->inf_line_id);
    }
}
