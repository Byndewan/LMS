<?php

namespace App\Support;

/**
 * Builds the brand palette from the one colour the admin picks.
 *
 * Whatever colour is chosen, text stays readable (WCAG AA, 4.5:1):
 *  - "on":   text drawn on the brand colour (white or near-black, whichever reads better);
 *  - "ink":  the brand colour darkened until it reads as text/links on white;
 *  - "dark": the 3D edge under brand buttons;
 *  - "soft" / "tint": light backgrounds (selected states, badges).
 */
final class BrandColor
{
    private const INK = [31, 27, 58];   // #1F1B3A, body text

    private const WHITE = [255, 255, 255];

    private const DARK_BG = [21, 18, 43];   // #15122B, dark mode background

    public static function isValid(?string $hex): bool
    {
        return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex) === 1;
    }

    /**
     * @return array{primary:string,dark:string,ink:string,on:string,soft:string,tint:string,
     *               ink_dark:string,soft_dark:string,tint_dark:string} hex colours
     */
    public static function palette(string $hex): array
    {
        $rgb = self::isValid($hex) ? self::toRgb($hex) : self::toRgb(SiteMode::DEFAULT_BRAND);

        $ink = $rgb;
        for ($i = 0; $i < 20 && self::contrast($ink, self::WHITE) < 4.5; $i++) {
            $ink = self::mix($ink, [0, 0, 0], 0.1);
        }

        // Dark mode: links/text must read on the dark background instead.
        $inkDark = $rgb;
        for ($i = 0; $i < 20 && self::contrast($inkDark, self::DARK_BG) < 4.5; $i++) {
            $inkDark = self::mix($inkDark, self::WHITE, 0.1);
        }

        $on = self::contrast(self::WHITE, $rgb) >= self::contrast(self::INK, $rgb) ? self::WHITE : self::INK;

        return [
            'primary' => self::toHex($rgb),
            'dark' => self::toHex(self::mix($rgb, [0, 0, 0], 0.25)),
            'ink' => self::toHex($ink),
            'on' => self::toHex($on),
            'soft' => self::toHex(self::mix($rgb, self::WHITE, 0.9)),
            'tint' => self::toHex(self::mix($rgb, self::WHITE, 0.75)),
            'ink_dark' => self::toHex($inkDark),
            'soft_dark' => self::toHex(self::mix($rgb, self::DARK_BG, 0.8)),
            'tint_dark' => self::toHex(self::mix($rgb, self::DARK_BG, 0.6)),
        ];
    }

    /**
     * CSS for the layouts: "R G B" triplets so Tailwind can add opacity (rgb(var(--x) / .5)),
     * with the dark-mode values under .dark.
     */
    public static function css(string $hex): string
    {
        $p = self::palette($hex);
        $var = fn ($name, $value) => '--brand-'.$name.':'.implode(' ', self::toRgb($value)).';';

        $light = '';
        foreach (['primary', 'dark', 'ink', 'on', 'soft', 'tint'] as $name) {
            $light .= $var($name, $p[$name]);
        }
        $dark = $var('ink', $p['ink_dark']).$var('soft', $p['soft_dark']).$var('tint', $p['tint_dark']);

        return ':root{'.$light.'}.dark{'.$dark.'}';
    }

    public static function contrast(array $a, array $b): float
    {
        [$l1, $l2] = [self::luminance($a), self::luminance($b)];

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    private static function luminance(array $rgb): float
    {
        $c = array_map(function ($v) {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    private static function mix(array $from, array $to, float $amount): array
    {
        return array_map(fn ($f, $t) => (int) round($f + ($t - $f) * $amount), $from, $to);
    }

    private static function toRgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }

    private static function toHex(array $rgb): string
    {
        return sprintf('#%02X%02X%02X', ...$rgb);
    }
}
