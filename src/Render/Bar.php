<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Outline of a bar, with rounded corners on the value side only.
 *
 * @internal
 */
final class Bar
{
    private function __construct()
    {
    }

    /**
     * @param float $base position of the start of the bar
     * @param float $end  position of the value, above or below the base
     */
    public static function vertical(float $x, float $width, float $base, float $end, float $radius): string
    {
        $radius = min($radius, $width / 2, abs($end - $base));
        $inner = $end + ($end < $base ? $radius : -$radius);
        $n = Markup::number(...);

        if ($radius <= 0) {
            return 'M'.$n($x).' '.$n($base).'V'.$n($end).'H'.$n($x + $width).'V'.$n($base).'Z';
        }

        return 'M'.$n($x).' '.$n($base).'V'.$n($inner)
            .'Q'.$n($x).' '.$n($end).' '.$n($x + $radius).' '.$n($end)
            .'H'.$n($x + $width - $radius)
            .'Q'.$n($x + $width).' '.$n($end).' '.$n($x + $width).' '.$n($inner)
            .'V'.$n($base).'Z';
    }

    /**
     * @param float $base position of the start of the bar
     * @param float $end  position of the value, on the right or left of the base
     */
    public static function horizontal(float $y, float $height, float $base, float $end, float $radius): string
    {
        $radius = min($radius, $height / 2, abs($end - $base));
        $inner = $end + ($end < $base ? $radius : -$radius);
        $n = Markup::number(...);

        if ($radius <= 0) {
            return 'M'.$n($base).' '.$n($y).'H'.$n($end).'V'.$n($y + $height).'H'.$n($base).'Z';
        }

        return 'M'.$n($base).' '.$n($y).'H'.$n($inner)
            .'Q'.$n($end).' '.$n($y).' '.$n($end).' '.$n($y + $radius)
            .'V'.$n($y + $height - $radius)
            .'Q'.$n($end).' '.$n($y + $height).' '.$n($inner).' '.$n($y + $height)
            .'H'.$n($base).'Z';
    }
}
