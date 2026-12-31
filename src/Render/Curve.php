<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Path through a list of points, from left to right.
 *
 * @internal
 */
final class Curve
{
    private function __construct()
    {
    }

    /**
     * Groups of consecutive known points: a missing value interrupts the line.
     *
     * @param list<array{float, float}|null> $points
     *
     * @return list<non-empty-list<array{float, float}>>
     */
    public static function segments(array $points): array
    {
        $segments = [];
        $current = [];
        foreach ($points as $point) {
            if (null !== $point) {
                $current[] = $point;
            } elseif ([] !== $current) {
                $segments[] = $current;
                $current = [];
            }
        }
        if ([] !== $current) {
            $segments[] = $current;
        }

        return $segments;
    }

    /**
     * @param non-empty-list<array{float, float}> $points
     */
    public static function path(array $points, bool $smooth): string
    {
        $path = 'M'.self::point($points[0][0], $points[0][1]);
        $slopes = $smooth ? self::slopes($points) : [];

        for ($i = 1, $count = \count($points); $i < $count; ++$i) {
            [$x, $y] = $points[$i];
            if (!$smooth) {
                $path .= 'L'.self::point($x, $y);
                continue;
            }
            [$previousX, $previousY] = $points[$i - 1];
            $third = ($x - $previousX) / 3;
            $path .= 'C'.self::point($previousX + $third, $previousY + $slopes[$i - 1] * $third)
                .' '.self::point($x - $third, $y - $slopes[$i] * $third)
                .' '.self::point($x, $y);
        }

        return $path;
    }

    /**
     * Closes a path down to a horizontal line.
     *
     * @param non-empty-list<array{float, float}> $points
     */
    public static function area(array $points, bool $smooth, float $base): string
    {
        return self::path($points, $smooth)
            .'L'.self::point($points[\count($points) - 1][0], $base)
            .'L'.self::point($points[0][0], $base).'Z';
    }

    /**
     * Slope of the curve at each point, by monotone interpolation: flat on the
     * peaks, and the harmonic mean of both sides elsewhere. The curve then stays
     * between two consecutive values.
     *
     * @param non-empty-list<array{float, float}> $points
     *
     * @return list<float>
     */
    private static function slopes(array $points): array
    {
        $last = \count($points) - 1;
        if (0 === $last) {
            return [0.0];
        }

        $sides = [];
        for ($i = 0; $i < $last; ++$i) {
            $sides[] = ($points[$i + 1][1] - $points[$i][1]) / ($points[$i + 1][0] - $points[$i][0]);
        }

        $slopes = [$sides[0]];
        for ($i = 1; $i < $last; ++$i) {
            $before = $sides[$i - 1];
            $after = $sides[$i];
            $slopes[] = $before * $after <= 0 ? 0.0 : 2 * $before * $after / ($before + $after);
        }
        $slopes[] = $sides[$last - 1];

        return $slopes;
    }

    private static function point(float $x, float $y): string
    {
        return Markup::number($x).' '.Markup::number($y);
    }
}
