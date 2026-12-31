<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Scale;

/**
 * Range of a value axis, extended to round ticks.
 *
 * The step is 1, 2 or 5 times a power of 10. There are always 3 to 6 ticks, and
 * the first and last ones are the bounds of the axis.
 *
 * @internal
 */
final readonly class LinearDomain
{
    private const MAX_INTERVALS = 5;

    /** Below this, the range is too small to be divided without rounding errors. */
    private const MIN_RELATIVE_RANGE = 1e-9;
    private const MIN_RANGE = 1e-300;

    /** Avoids an extra tick when a value is over by a rounding error. */
    private const TOLERANCE = 1e-9;

    public float $min;
    public float $max;

    /**
     * @param non-empty-list<float> $ticks ticks, in ascending order
     */
    private function __construct(public array $ticks)
    {
        $this->min = $ticks[0];
        $this->max = $ticks[\count($ticks) - 1];
    }

    /**
     * @param array<int|float|null> $values finite values; null is ignored
     * @param int|float             $base   value always visible on the axis, zero unless explicitly set
     *
     * @throws \RangeException if the range of the values exceeds the capacity of a float
     */
    public static function fromValues(array $values, int|float $base = 0): self
    {
        $min = $max = (float) $base;
        foreach ($values as $value) {
            if (null !== $value) {
                $min = min($min, (float) $value);
                $max = max($max, (float) $value);
            }
        }

        $magnitude = max(abs($min), abs($max));
        if ($max - $min <= max(self::MIN_RANGE, $magnitude * self::MIN_RELATIVE_RANGE)) {
            $max = $min + ($magnitude > self::MIN_RANGE ? $magnitude : 1.0);
        }

        if (!is_finite($max - $min)) {
            throw new \RangeException('The range of the values is too large to be represented.');
        }

        return new self(self::ticks($min, $max));
    }

    /**
     * Takes the smallest round step giving at most 5 intervals. The previous
     * step gave at least 6, and the ratio between two consecutive steps is at
     * most 2.5: at least 2 intervals always remain.
     *
     * @return non-empty-list<float>
     */
    private static function ticks(float $min, float $max): array
    {
        $exponent = (int) floor(log10($max - $min)) - 1;

        while (true) {
            foreach ([1, 2, 5] as $mantissa) {
                $step = self::multiple($mantissa, $exponent);
                $first = (int) floor($min / $step + self::TOLERANCE);
                $last = (int) ceil($max / $step - self::TOLERANCE);

                if ($last - $first <= self::MAX_INTERVALS) {
                    $ticks = array_map(
                        static fn (int $index): float => self::multiple($index * $mantissa, $exponent),
                        range($first, $last),
                    );
                    if (!is_finite($ticks[\count($ticks) - 1] - $ticks[0])) {
                        throw new \RangeException('The range of the values is too large to be represented.');
                    }

                    return $ticks;
                }
            }
            ++$exponent;
        }
    }

    /**
     * Dividing by 10 gives 0.3 where multiplying by 0.1 gives 0.30000000000000004.
     */
    private static function multiple(int $factor, int $exponent): float
    {
        return $exponent < 0 ? $factor / 10.0 ** -$exponent : $factor * 10.0 ** $exponent;
    }
}
