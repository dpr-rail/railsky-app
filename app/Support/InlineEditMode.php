<?php

namespace App\Support;

class InlineEditMode
{
    protected static ?bool $activeCache = null;

    protected static array $pairCache = [];

    protected static ?array $deTranslations = null;

    protected static ?array $enTranslations = null;

    public static function isActive(): bool
    {
        if (static::$activeCache !== null) {
            return static::$activeCache;
        }

        try {
            if (! session()->has('inline_translate_mode') || ! session('inline_translate_mode')) {
                return static::$activeCache = false;
            }

            $user = auth()->user();

            return static::$activeCache = (bool) ($user && ($user->hasRole('tenant_admin') || $user->user_type === 'tenant_admin'));
        } catch (\Throwable $e) {
            return static::$activeCache = false;
        }
    }

    /**
     * Resolve the [de, en] value pair for a given translation key.
     *
     * @return array{0: string, 1: string}
     */
    public static function resolvePair(string $key): array
    {
        if (isset(static::$pairCache[$key])) {
            return static::$pairCache[$key];
        }

        [$group, $nestedKey] = static::splitKey($key);

        $de = data_get(static::loadGroup('de', $group), $nestedKey, '');
        $en = data_get(static::loadGroup('en', $group), $nestedKey, '');

        return static::$pairCache[$key] = [(string) $de, (string) $en];
    }

    protected static function splitKey(string $key): array
    {
        $parts = explode('.', $key, 2);

        return [$parts[0], $parts[1] ?? ''];
    }

    protected static function loadGroup(string $locale, string $group): array
    {
        $cacheProperty = $locale === 'de' ? 'deTranslations' : 'enTranslations';

        if (static::$$cacheProperty !== null && array_key_exists($group, static::$$cacheProperty)) {
            return static::$$cacheProperty[$group];
        }

        $loaded = app('translation.loader')->load($locale, $group);

        if (static::$$cacheProperty === null) {
            static::$$cacheProperty = [];
        }

        static::$$cacheProperty[$group] = $loaded;

        return $loaded;
    }

    /**
     * Reset all static request-scoped caches. Used by tests between cases.
     */
    public static function flush(): void
    {
        static::$activeCache = null;
        static::$pairCache = [];
        static::$deTranslations = null;
        static::$enTranslations = null;
    }
}
