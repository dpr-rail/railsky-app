<?php

namespace App\Filament\Concerns;

trait BelongsToInfrastructureModule
{
    public static function shouldRegisterNavigation(): bool
    {
        if (! static::$shouldRegisterNavigation) {
            return false;
        }
        try {
            if (current_module_context() !== 'infrastructure') {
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
