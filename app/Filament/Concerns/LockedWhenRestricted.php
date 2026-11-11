<?php

namespace App\Filament\Concerns;

use App\Support\Restrictions;

/**
 * For Filament pages that have no permission code of their own (profile, 2FA,
 * module settings): inaccessible while a restriction add-on locks the UI.
 * No-op on a normal installation.
 */
trait LockedWhenRestricted
{
    public static function canAccess(): bool
    {
        if (Restrictions::uiLocked()) {
            return false;
        }

        return parent::canAccess();
    }
}
