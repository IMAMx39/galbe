<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Black and white fill of a series, drawn line by line.
 *
 * @internal
 */
final class Hatch
{
    public const SPACING = 5.0;

    /** Angles of the lines of each series, in degrees. The first one is solid, the third one is white. */
    private const ANGLES = [[], [45], [], [135], [0], [45, 135]];

    private function __construct()
    {
    }

    public static function isSolid(int $series): bool
    {
        return 0 === $series % \count(self::ANGLES);
    }

    /**
     * Lines of a series over a shape, as the "d" attribute of a path. Empty for a solid or white fill.
     */
    public static function lines(int $series, ShapeInterface $shape, float $spacing = self::SPACING): string
    {
        [$left, $top, $right, $bottom] = $shape->bounds();
        $path = '';
        foreach (self::ANGLES[$series % \count(self::ANGLES)] as $angle) {
            $dx = cos(deg2rad($angle));
            $dy = -sin(deg2rad($angle));

            // Distance of each corner to the parallel line through the origin.
            $distances = [];
            foreach ([[$left, $top], [$right, $top], [$left, $bottom], [$right, $bottom]] as [$x, $y]) {
                $distances[] = $y * $dx - $x * $dy;
            }

            for ($i = (int) ceil(min($distances) / $spacing), $last = max($distances) / $spacing; $i <= $last; ++$i) {
                $x = -$dy * $i * $spacing;
                $y = $dx * $i * $spacing;
                foreach ($shape->clip($x, $y, $dx, $dy) as [$from, $to]) {
                    $path .= 'M'.Markup::number($x + $from * $dx).' '.Markup::number($y + $from * $dy)
                        .'L'.Markup::number($x + $to * $dx).' '.Markup::number($y + $to * $dy);
                }
            }
        }

        return $path;
    }
}
