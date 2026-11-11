<?php

namespace App\Support;

use Closure;

/**
 * Neutral extension point for deployments that need to restrict the UI
 * (e.g. a read-mostly showcase instance). Add-on packages register resolvers
 * from their service provider; without any registered resolver every method
 * is a no-op, so a normal installation is never affected.
 */
final class Restrictions
{
    /** @var list<Closure(string): bool> */
    private static array $codeHiders = [];

    /** @var list<Closure(): bool> */
    private static array $uiLockers = [];

    /** Register a resolver that returns true when the module/feature $code must stay invisible. */
    public static function hideCodesUsing(Closure $resolver): void
    {
        self::$codeHiders[] = $resolver;
    }

    /** Register a resolver that returns true when settings/profile style pages must be locked. */
    public static function lockUiUsing(Closure $resolver): void
    {
        self::$uiLockers[] = $resolver;
    }

    public static function hides(string $code): bool
    {
        foreach (self::$codeHiders as $resolver) {
            if ($resolver($code)) {
                return true;
            }
        }

        return false;
    }

    public static function uiLocked(): bool
    {
        foreach (self::$uiLockers as $resolver) {
            if ($resolver()) {
                return true;
            }
        }

        return false;
    }
}
