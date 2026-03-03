<?php

namespace App\Observers;

use App\Models\Translation;
use App\Translation\DatabaseTranslationLoader;

/**
 * Observer for Translation model
 *
 * Automatically clears the translation cache when translations are modified.
 */
class TranslationObserver
{
    /**
     * Handle the Translation "created" event.
     */
    public function created(Translation $translation): void
    {
        $this->clearCacheForTranslation($translation);
    }

    /**
     * Handle the Translation "updated" event.
     */
    public function updated(Translation $translation): void
    {
        $this->clearCacheForTranslation($translation);
    }

    /**
     * Handle the Translation "deleted" event.
     */
    public function deleted(Translation $translation): void
    {
        $this->clearCacheForTranslation($translation);
    }

    /**
     * Clear the cache for a specific translation.
     */
    protected function clearCacheForTranslation(Translation $translation): void
    {
        // Extract the group from the key (e.g., "railsky.resources.user" -> "railsky")
        $keyParts = explode('.', $translation->key);
        $group = $keyParts[0] ?? 'general';

        // Clear cache for this locale and group
        $loader = app('translation.loader');

        if ($loader instanceof DatabaseTranslationLoader) {
            $loader->clearCache($translation->locale, $group);
        }
    }
}
