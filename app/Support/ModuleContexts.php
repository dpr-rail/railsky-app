<?php

namespace App\Support;

/**
 * Registry for additional top-bar module contexts (beyond the built-in
 * personnel / infrastructure / reports). Optional packages register their own
 * context from their service provider; without any registration this is a no-op.
 */
final class ModuleContexts
{
    /** @var array<string, array{module: string, icon: string}> */
    private static array $extra = [];

    public static function register(string $key, string $moduleCode, string $icon): void
    {
        self::$extra[$key] = ['module' => $moduleCode, 'icon' => $icon];
    }

    /** @return array<string, array{module: string, icon: string}> */
    public static function extra(): array
    {
        return self::$extra;
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::$extra);
    }
}
