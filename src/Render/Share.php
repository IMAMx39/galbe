<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Model\NumberFormat;

/**
 * Writes a percentage with at most one decimal, without hiding small differences.
 *
 * @internal
 */
final class Share
{
    private const PRECISION = 0.001;

    private function __construct()
    {
    }

    /**
     * Never writes 0% for something, nor 100% for less than the whole.
     */
    public static function format(float $share): string
    {
        $format = new NumberFormat('percent scale/100', '.#');

        if ($share > 0 && $share < self::PRECISION) {
            return '< '.$format->format(self::PRECISION);
        }
        if ($share < 1 && $share > 1 - self::PRECISION) {
            return $format->format(1 - self::PRECISION);
        }

        return $format->format($share);
    }
}
