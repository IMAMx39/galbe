<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Layout;

/**
 * Spreads the labels placed at the end of lines so that they never overlap.
 *
 * @internal
 */
final class EndLabels
{
    private function __construct()
    {
    }

    /**
     * @param array<int, float> $positions wanted vertical centers, by series
     *
     * @return array<int, float>|null adjusted centers with the same keys, null when there is not enough room
     */
    public static function spread(array $positions, float $top, float $bottom, float $lineHeight): ?array
    {
        if ((\count($positions) - 1) * $lineHeight > $bottom - $top) {
            return null;
        }

        asort($positions);
        $minimum = $top;
        foreach ($positions as $key => $position) {
            $positions[$key] = max($position, $minimum);
            $minimum = $positions[$key] + $lineHeight;
        }

        $maximum = $bottom;
        foreach (array_reverse(array_keys($positions)) as $key) {
            $positions[$key] = min($positions[$key], $maximum);
            $maximum = $positions[$key] - $lineHeight;
        }

        return $positions;
    }
}
