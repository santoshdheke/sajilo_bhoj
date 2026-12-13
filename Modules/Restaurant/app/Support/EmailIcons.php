<?php

namespace Modules\Restaurant\Support;

use App\Support\EmailIcons as BaseEmailIcons;

/** Email icons (App\Support\EmailIcons) plus the restaurant logo mark. */
class EmailIcons extends BaseEmailIcons
{
    /**
     * The website's default logo mark (partials/brand-logo: dish, steam, leaves, swoosh),
     * same shapes and shades: main = brand, dark = 78% brand + black, soft = 30% brand + white.
     * Displayed at 96×60 (SVG viewBox 240×150 scaled by 0.4).
     */
    public static function brandMark(string $hex): string
    {
        return self::draw(96, 60, function ($im, $s) use ($hex) {
            $k = 0.4 * $s; // viewBox unit -> pixels
            $main = self::rgb($im, $hex);
            $dark = self::rgb($im, self::mix($hex, .78, false));
            $soft = self::rgb($im, self::mix($hex, .30));
            [$r, $g, $b] = sscanf(ltrim($hex, '#'), '%02x%02x%02x');
            $leaf = imagecolorallocatealpha($im, $r, $g, $b, 19); // ~85% opacity
            $shine = imagecolorallocatealpha($im, 255, 255, 255, 64); // ~50% white
            $pt = fn (array $p) => array_merge(...array_map(fn ($xy) => [(int) round($xy[0] * $k), (int) round($xy[1] * $k)], $p));

            // steam (stroked S-curves)
            foreach ([[[104, 40], [95, 29], [113, 25], [104, 13]], [[122, 36], [113, 25], [131, 21], [122, 9]]] as $c) {
                $pts = self::cubic(...$c);
                for ($i = 1; $i < count($pts); $i++) {
                    self::line($im, $pts[$i - 1][0] * $k, $pts[$i - 1][1] * $k, $pts[$i][0] * $k, $pts[$i][1] * $k, 7 * $k, $soft);
                }
            }
            // dome, knob, plate
            imagefilledarc($im, (int) (120 * $k), (int) (104 * $k), (int) (124 * $k), (int) (112 * $k), 180, 360, $main, IMG_ARC_PIE);
            imagefilledellipse($im, (int) (120 * $k), (int) (47 * $k), (int) (18 * $k), (int) (18 * $k), $main);
            self::line($im, 55.5 * $k, 105.5 * $k, 184.5 * $k, 105.5 * $k, 11 * $k, $dark);
            // shine on the dome
            $sh = self::quad([78, 86], [84, 64], [106, 60]);
            for ($i = 1; $i < count($sh); $i++) {
                self::line($im, $sh[$i - 1][0] * $k, $sh[$i - 1][1] * $k, $sh[$i][0] * $k, $sh[$i][1] * $k, 7 * $k, $shine);
            }
            // leaves
            imagefilledpolygon($im, $pt([...self::cubic([176, 88], [186, 68], [206, 62], [226, 64]), ...self::cubic([226, 64], [218, 84], [198, 94], [176, 88])]), $leaf);
            imagefilledpolygon($im, $pt([...self::cubic([182, 102], [196, 92], [214, 92], [228, 102]), ...self::cubic([228, 102], [214, 112], [196, 112], [182, 102])]), $soft);
            // swoosh underneath
            imagefilledpolygon($im, $pt([
                ...self::cubic([12, 136], [52, 114], [104, 108], [162, 120]),
                ...self::cubic([162, 120], [188, 126], [208, 122], [232, 112]),
                ...self::cubic([232, 112], [212, 134], [170, 142], [130, 136]),
                ...self::cubic([130, 136], [86, 130], [46, 130], [12, 136]),
            ]), $main);
        });
    }
}
