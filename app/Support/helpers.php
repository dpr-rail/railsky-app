<?php

use App\Support\InlineEditMode;
use Illuminate\Support\HtmlString;

if (! function_exists('t')) {
    /**
     * Drop-in replacement for __() that additionally makes railsky.* labels
     * clickable when the tenant admin's inline translation mode is active.
     */
    function t(string $key, array $replace = [], ?string $locale = null): string|HtmlString
    {
        if (! str_starts_with($key, 'railsky.') || ! InlineEditMode::isActive()) {
            return __($key, $replace, $locale);
        }

        $displayValue = __($key, $replace, $locale);
        [$de, $en] = InlineEditMode::resolvePair($key);

        return new HtmlString(
            '<span class="railsky-i18n-editable" data-i18n-key="'.e($key).'" '
            .'data-i18n-de="'.e($de).'" data-i18n-en="'.e($en).'">'.e($displayValue).'</span>'
        );
    }
}
