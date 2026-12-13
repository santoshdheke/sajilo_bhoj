<?php

namespace App\Support;

/**
 * Small PNG icons for emails, drawn in the workspace's brand colour.
 * Each module extends this with its own logo mark (brandMark).
 * Email apps don't show SVG or icon fonts reliably, so icons are drawn with GD:
 * at 4× size, then scaled down for smooth edges (output is 2× for sharp screens).
 */
class EmailIcons
{
    private const S = 4; // supersampling factor

    /** Points along a cubic Bézier curve. */
    protected static function cubic(array $p0, array $p1, array $p2, array $p3, int $n = 24): array
    {
        $out = [];
        for ($i = 0; $i <= $n; $i++) {
            $t = $i / $n; $u = 1 - $t;
            $out[] = [
                $u ** 3 * $p0[0] + 3 * $u ** 2 * $t * $p1[0] + 3 * $u * $t ** 2 * $p2[0] + $t ** 3 * $p3[0],
                $u ** 3 * $p0[1] + 3 * $u ** 2 * $t * $p1[1] + 3 * $u * $t ** 2 * $p2[1] + $t ** 3 * $p3[1],
            ];
        }

        return $out;
    }

    /** Points along a quadratic Bézier curve. */
    protected static function quad(array $p0, array $p1, array $p2, int $n = 16): array
    {
        $out = [];
        for ($i = 0; $i <= $n; $i++) {
            $t = $i / $n; $u = 1 - $t;
            $out[] = [$u * $u * $p0[0] + 2 * $u * $t * $p1[0] + $t * $t * $p2[0], $u * $u * $p0[1] + 2 * $u * $t * $p1[1] + $t * $t * $p2[1]];
        }

        return $out;
    }

    /** Filled shield with a white check. Displayed at 34×38. */
    public static function shield(string $hex): string
    {
        return static::draw(34, 38, function ($im, $s) use ($hex) {
            $c = static::rgb($im, $hex);
            $pts = [17, 1, 32, 6, 31, 19, 26, 29, 17, 37, 8, 29, 3, 19, 2, 6];
            imagefilledpolygon($im, array_map(fn ($v) => (int) ($v * $s), $pts), $c);
            $w = imagecolorallocate($im, 255, 255, 255);
            static::line($im, 10 * $s, 19 * $s, 15 * $s, 24 * $s, 3.4 * $s, $w);
            static::line($im, 15 * $s, 24 * $s, 24 * $s, 13 * $s, 3.4 * $s, $w);
        });
    }

    /** Outlined clock. Displayed at 24×24. */
    public static function clock(string $hex): string
    {
        return static::draw(24, 24, function ($im, $s) use ($hex) {
            $c = static::rgb($im, $hex);
            imagesetthickness($im, 1);
            for ($t = 0; $t < 2.2 * $s; $t++) { // thick ring
                imageellipse($im, 12 * $s, 12 * $s, (int) (21 * $s - $t * 2), (int) (21 * $s - $t * 2), $c);
            }
            static::line($im, 12 * $s, 12 * $s, 12 * $s, 6.5 * $s, 2.2 * $s, $c);
            static::line($im, 12 * $s, 12 * $s, 16 * $s, 14.5 * $s, 2.2 * $s, $c);
        });
    }

    /** Filled heart. Displayed at 22×20. */
    public static function heart(string $hex): string
    {
        return static::draw(22, 20, function ($im, $s) use ($hex) {
            $c = static::rgb($im, $hex);
            imagefilledellipse($im, (int) (6.2 * $s), (int) (6.5 * $s), (int) (11.6 * $s), (int) (11.6 * $s), $c);
            imagefilledellipse($im, (int) (15.8 * $s), (int) (6.5 * $s), (int) (11.6 * $s), (int) (11.6 * $s), $c);
            imagefilledpolygon($im, array_map(fn ($v) => (int) ($v * $s), [1, 8.5, 21, 8.5, 11, 19]), $c);
        });
    }

    protected static function draw(int $w, int $h, callable $paint): string
    {
        $s = self::S * 2; // draw at 8× of display = 4× of the 2× output
        $big = imagecreatetruecolor($w * $s, $h * $s);
        imagesavealpha($big, true);
        imagealphablending($big, false);
        imagefill($big, 0, 0, imagecolorallocatealpha($big, 0, 0, 0, 127));
        imagealphablending($big, true);
        $paint($big, $s);

        $out = imagecreatetruecolor($w * 2, $h * 2);
        imagesavealpha($out, true);
        imagealphablending($out, false);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $big, 0, 0, 0, 0, $w * 2, $h * 2, $w * $s, $h * $s);

        ob_start();
        imagepng($out);

        return ob_get_clean();
    }

    /** Thick line with round caps. */
    protected static function line($im, float $x1, float $y1, float $x2, float $y2, float $width, int $color): void
    {
        imagesetthickness($im, (int) round($width));
        imageline($im, (int) $x1, (int) $y1, (int) $x2, (int) $y2, $color);
        imagesetthickness($im, 1);
        $r = (int) round($width);
        imagefilledellipse($im, (int) $x1, (int) $y1, $r, $r, $color);
        imagefilledellipse($im, (int) $x2, (int) $y2, $r, $r, $color);
    }

    protected static function rgb($im, string $hex): int
    {
        [$r, $g, $b] = sscanf(ltrim($hex, '#'), '%02x%02x%02x');

        return imagecolorallocate($im, $r, $g, $b);
    }

    /** Mix a colour with white (amount 0–1 of the colour kept) or black (toWhite=false). */
    public static function mix(string $hex, float $keep, bool $toWhite = true): string
    {
        $with = $toWhite ? 255 : 0;

        return '#' . implode('', array_map(
            fn ($c) => sprintf('%02x', (int) round(hexdec($c) * $keep + $with * (1 - $keep))),
            str_split(ltrim($hex, '#'), 2),
        ));
    }
}
