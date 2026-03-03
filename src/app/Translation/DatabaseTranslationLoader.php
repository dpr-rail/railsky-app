<?php

namespace App\Translation;

use App\Models\Translation;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\Facades\Cache;
use Illuminate\Translation\FileLoader;

/**
 * Database-first Translation Loader
 *
 * Checks the database for translations first, then falls back to file-based translations.
 * Includes caching for performance optimization.
 */
class DatabaseTranslationLoader implements Loader
{
    /**
     * The file loader instance for fallback.
     */
    protected FileLoader $fileLoader;

    /**
     * Cache TTL in seconds (5 minutes).
     */
    protected int $cacheTtl = 300;

    /**
     * Cache key prefix.
     */
    protected string $cachePrefix = 'translations';

    /**
     * Create a new database translation loader instance.
     */
    public function __construct(FileLoader $fileLoader)
    {
        $this->fileLoader = $fileLoader;
    }

    /**
     * Load the messages for the given locale.
     *
     * @param  string  $locale
     * @param  string  $group
     * @param  string|null  $namespace
     */
    public function load($locale, $group, $namespace = null): array
    {
        // First, get file-based translations as fallback
        $fileTranslations = $this->fileLoader->load($locale, $group, $namespace);

        // Then, get database translations and merge (database takes priority)
        $dbTranslations = $this->loadFromDatabase($locale, $group, $namespace);

        // Merge: database translations override file translations
        return array_replace_recursive($fileTranslations, $dbTranslations);
    }

    /**
     * Load translations from database with caching.
     */
    protected function loadFromDatabase(string $locale, string $group, ?string $namespace = null): array
    {
        $cacheKey = $this->getCacheKey($locale, $group, $namespace);

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($locale, $group, $namespace) {
            return $this->fetchFromDatabase($locale, $group, $namespace);
        });
    }

    /**
     * Fetch translations directly from the database.
     */
    protected function fetchFromDatabase(string $locale, string $group, ?string $namespace = null): array
    {
        try {
            // Handle '*' namespace as no namespace (Laravel's default namespace marker)
            $hasNamespace = $namespace && $namespace !== '*';

            // Get all translations for this locale that start with the group prefix
            $prefix = $hasNamespace ? "{$namespace}::{$group}." : "{$group}.";

            $translations = Translation::where('locale', $locale)
                ->where('key', 'like', $prefix.'%')
                ->pluck('value', 'key')
                ->toArray();

            // Convert flat dot-notation keys to nested array
            return $this->convertToNestedArray($translations, $prefix);
        } catch (\Exception $e) {
            // If database is not available (e.g., during migrations), return empty array
            return [];
        }
    }

    /**
     * Convert flat dot-notation keys to nested array structure.
     */
    protected function convertToNestedArray(array $translations, string $prefix): array
    {
        $result = [];

        foreach ($translations as $key => $value) {
            // Remove the prefix (e.g., "railsky.") to get the nested key
            $nestedKey = substr($key, strlen($prefix));

            // Set the value using dot notation
            data_set($result, $nestedKey, $value);
        }

        return $result;
    }

    /**
     * Get the cache key for the given parameters.
     */
    protected function getCacheKey(string $locale, string $group, ?string $namespace = null): string
    {
        $key = "{$this->cachePrefix}.{$locale}.{$group}";

        // Handle '*' namespace as no namespace
        if ($namespace && $namespace !== '*') {
            $key .= ".{$namespace}";
        }

        return $key;
    }

    /**
     * Add a new namespace to the loader.
     *
     * @param  string  $namespace
     * @param  string  $hint
     */
    public function addNamespace($namespace, $hint): void
    {
        $this->fileLoader->addNamespace($namespace, $hint);
    }

    /**
     * Add a new JSON path to the loader.
     *
     * @param  string  $path
     */
    public function addJsonPath($path): void
    {
        $this->fileLoader->addJsonPath($path);
    }

    /**
     * Get an array of all the registered namespaces.
     */
    public function namespaces(): array
    {
        return $this->fileLoader->namespaces();
    }

    /**
     * Clear the translation cache for a specific locale/group or all translations.
     */
    public function clearCache(?string $locale = null, ?string $group = null, ?string $namespace = null): void
    {
        if ($locale && $group) {
            Cache::forget($this->getCacheKey($locale, $group, $namespace));
        } else {
            // Clear all translation caches
            Cache::flush(); // Note: In production, use tagged caches or pattern-based deletion
        }
    }

    /**
     * Clear all translation caches.
     */
    public static function clearAllCaches(): void
    {
        $locales = ['en', 'de'];
        $groups = ['railsky', 'onboarding', 'auth', 'validation', 'personnel'];

        foreach ($locales as $locale) {
            foreach ($groups as $group) {
                Cache::forget("translations.{$locale}.{$group}");
            }
        }
    }
}
