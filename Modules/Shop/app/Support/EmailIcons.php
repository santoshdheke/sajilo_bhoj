<?php

namespace Modules\Shop\Support;

use App\Support\EmailIcons as BaseEmailIcons;

/** Email icons (App\Support\EmailIcons) plus the shop logo mark. */
class EmailIcons extends BaseEmailIcons
{
    /**
     * The shop's store-front logo, same shapes as the SVG in partials/auth-split/side.
     * Displayed at 48×48 (the SVG's viewBox size).
     */
    public static function brandMark(string $hex): string
    {
        return self::draw(48, 48, function ($im, $s) use ($hex) {
            $color = self::rgb($im, $hex);

            $paths = [
                [[8, 18], [11, 9], [37, 9], [40, 18]],   // awning
                [                                         // scalloped edge
                    ...self::cubic([8, 18], [8, 21], [10.5, 23], [13.3, 23]),
                    ...self::cubic([13.3, 23], [16.1, 23], [18.7, 21], [18.7, 18]),
                    ...self::cubic([18.7, 18], [18.7, 21], [21.2, 23], [24, 23]),
                    ...self::cubic([24, 23], [26.8, 23], [29.3, 21], [29.3, 18]),
                    ...self::cubic([29.3, 18], [29.3, 21], [31.9, 23], [34.7, 23]),
                    ...self::cubic([34.7, 23], [37.5, 23], [40, 21], [40, 18]),
                ],
                [[11, 23], [11, 39], [37, 39], [37, 23]], // walls
                [[20, 39], [20, 30], [28, 30], [28, 39]], // door
            ];

            foreach ($paths as $points) {
                for ($i = 1; $i < count($points); $i++) {
                    [$x1, $y1] = $points[$i - 1];
                    [$x2, $y2] = $points[$i];
                    self::line($im, $x1 * $s, $y1 * $s, $x2 * $s, $y2 * $s, 3.2 * $s, $color);
                }
            }
        });
    }
}
