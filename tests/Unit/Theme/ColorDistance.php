<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Theme;

/**
 * Difference between two colors, as seen with or without color blindness.
 *
 * Euclidean distance in OKLab, times 100. Color blindness is simulated with the
 * matrices of Machado, Oliveira and Fernandes (2009), at full severity.
 */
final class ColorDistance
{
    private const SIMULATIONS = [
        'protan' => [[0.152286, 1.052583, -0.204868], [0.114503, 0.786281, 0.099216], [-0.003882, -0.048116, 1.051998]],
        'deutan' => [[0.367322, 0.860646, -0.227968], [0.280085, 0.672501, 0.047413], [-0.011820, 0.042940, 0.968881]],
    ];

    private function __construct()
    {
    }

    /**
     * @param 'protan'|'deutan'|null $vision null for full color vision
     */
    public static function between(string $first, string $second, ?string $vision = null): float
    {
        [$l1, $a1, $b1] = self::oklab(self::linear($first), $vision);
        [$l2, $a2, $b2] = self::oklab(self::linear($second), $vision);

        return 100 * sqrt(($l1 - $l2) ** 2 + ($a1 - $a2) ** 2 + ($b1 - $b2) ** 2);
    }

    public static function contrast(string $first, string $second): float
    {
        $luminances = [];
        foreach ([$first, $second] as $color) {
            [$red, $green, $blue] = self::linear($color);
            $luminances[] = 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
        }

        return (max($luminances) + 0.05) / (min($luminances) + 0.05);
    }

    /**
     * @return array{float, float, float}
     */
    private static function linear(string $color): array
    {
        $channel = static function (int $offset) use ($color): float {
            $value = hexdec(substr($color, $offset, 2)) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        return [$channel(1), $channel(3), $channel(5)];
    }

    /**
     * @param array{float, float, float} $rgb
     * @param 'protan'|'deutan'|null     $vision
     *
     * @return array{float, float, float}
     */
    private static function oklab(array $rgb, ?string $vision): array
    {
        if (null !== $vision) {
            [$red, $green, $blue] = self::SIMULATIONS[$vision];
            $rgb = [self::mix($red, $rgb), self::mix($green, $rgb), self::mix($blue, $rgb)];
        }

        $l = (0.4122214708 * $rgb[0] + 0.5363325363 * $rgb[1] + 0.0514459929 * $rgb[2]) ** (1 / 3);
        $m = (0.2119034982 * $rgb[0] + 0.6806995451 * $rgb[1] + 0.1073969566 * $rgb[2]) ** (1 / 3);
        $s = (0.0883024619 * $rgb[0] + 0.2817188376 * $rgb[1] + 0.6299787005 * $rgb[2]) ** (1 / 3);

        return [
            0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
            1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s,
            0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s,
        ];
    }

    /**
     * @param array{float, float, float} $weights
     * @param array{float, float, float} $rgb
     */
    private static function mix(array $weights, array $rgb): float
    {
        return max(0.0, min(1.0, $weights[0] * $rgb[0] + $weights[1] * $rgb[1] + $weights[2] * $rgb[2]));
    }
}
