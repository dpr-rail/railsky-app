<?php

namespace App\Filament\Concerns;

trait BelongsToPersonnelModule
{
    public static function shouldRegisterNavigation(): bool
    {
        if (! static::$shouldRegisterNavigation) {
            return false;
        }
        try {
            if (current_module_context() !== 'personnel') {
                return false;
            }
        } catch (\Throwable) {
            // Fall through when context is unavailable
        }
        if (method_exists(static::class, 'canViewAny')) {
            return static::canViewAny();
        }

        return true;
    }
}
