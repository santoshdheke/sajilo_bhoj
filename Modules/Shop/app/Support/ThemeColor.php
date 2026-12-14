<?php

namespace Modules\Shop\Support;

/**
 * Shades of the shop's theme colour (hex without "#"). The live preview in
 * setting/partials/theme.blade.php does the same maths in JavaScript: change both together.
 */
class ThemeColor
{
    /** Deep shade for the top bar, footer and headings: dark enough for white text. */
    public static function dark(string $hex): string
    {
        for ($factor = .42; $factor > .05; $factor -= .04) {
            $dark = vsprintf('%02x%02x%02x', array_map(fn ($c) => (int) round($c * $factor), self::rgb($hex)));
            if (self::contrast($dark, 'ffffff') >= 9) {
                break;
            }
        }

        return $dark;
    }

    /** Text on the theme colour: white, or near-black on light colours such as yellow. */
    public static function textOn(string $hex): string
    {
        return self::contrast($hex, 'ffffff') >= 2.5 ? 'ffffff' : '1f2937';
    }

    private static function rgb(string $hex): array
    {
        return array_map('hexdec', str_split($hex, 2));
    }

    /** WCAG contrast ratio, 1 to 21. */
    private static function contrast(string $a, string $b): float
    {
        $light = function (string $hex) {
            [$r, $g, $b] = array_map(fn ($c) => ($c /= 255) <= .03928 ? $c / 12.92 : (($c + .055) / 1.055) ** 2.4, self::rgb($hex));

            return .2126 * $r + .7152 * $g + .0722 * $b + .05;
        };

        return max($light($a), $light($b)) / min($light($a), $light($b));
    }
}
