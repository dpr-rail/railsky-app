<?php

if (! function_exists('t')) {
    /**
     * Drop-in replacement for __(). Kept as a distinct function (rather than
     * inlining __() at every call site) purely so existing call sites don't
     * need touching if a similar need ever comes up again.
     */
    function t(string $key, array $replace = [], ?string $locale = null): string
    {
        return __($key, $replace, $locale);
    }
}
