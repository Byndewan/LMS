<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans rich-text HTML written by instructors/admins (course descriptions, lecture content)
 * before it is printed with {!! !!}: keeps formatting tags, drops scripts, event handlers
 * (onclick, onerror, ...) and javascript: links.
 */
class Html
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig())
                ->allowSafeElements()
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->allowMediaSchemes(['http', 'https', 'data'])
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->withMaxInputLength(200000)
        );

        return self::$sanitizer->sanitize($html);
    }
}
