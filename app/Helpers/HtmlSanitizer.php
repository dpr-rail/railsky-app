<?php

namespace App\Helpers;

class HtmlSanitizer
{
    private const ALLOWED_HTML_TAGS = '<p><br><h1><h2><h3><h4><h5><h6>'
        .'<strong><em><u><b><i><s>'
        .'<ul><ol><li><a><span><div>'
        .'<table><thead><tbody><tr><td><th>'
        .'<img><hr><blockquote>';

    private const ALLOWED_SVG_TAGS = '<svg><g><path><circle><rect><line><polyline><polygon>'
        .'<text><tspan><defs><use><symbol><title><desc>'
        .'<linearGradient><radialGradient><stop><clipPath><mask>'
        .'<filter><feBlend><feColorMatrix><feFlood><feGaussianBlur>'
        .'<ellipse><marker>';

    /**
     * Pattern strips event-handler attributes and javascript: protocol injections.
     * Applied after strip_tags to catch anything strip_tags missed.
     */
    private const DANGEROUS_ATTR_PATTERN = '/\s+(?:on\w+|href\s*=\s*["\']?\s*javascript|src\s*=\s*["\']?\s*(?:javascript|data:text\/html))[^>]*/i';

    public static function sanitize(?string $html): string
    {
        if (empty($html)) {
            return '';
        }

        $html = strip_tags($html, self::ALLOWED_HTML_TAGS);
        $html = preg_replace(self::DANGEROUS_ATTR_PATTERN, '', $html);

        return $html;
    }

    public static function sanitizeSvg(?string $svg): string
    {
        if (empty($svg)) {
            return '';
        }

        $svg = strip_tags($svg, self::ALLOWED_HTML_TAGS.self::ALLOWED_SVG_TAGS);
        $svg = preg_replace(self::DANGEROUS_ATTR_PATTERN, '', $svg);

        return $svg;
    }
}
