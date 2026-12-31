<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Values of one category, stacked in the order of the series.
 *
 * @internal
 */
final readonly class Stack
{
    /**
     * @param list<StackSegment|null> $segments one per series, null when there is nothing to draw
     * @param float                   $top      sum of the positive values
     * @param float                   $bottom   sum of the negative values
     * @param float|null              $total    net sum of the known values, null when there is none
     * @param bool                    $partial  whether some values are missing from the total
     */
    private function __construct(
        public array $segments,
        public float $top,
        public float $bottom,
        public ?float $total,
        public bool $partial,
    ) {
    }

    /**
     * @param list<Series> $series series of the same length
     *
     * @return list<self> one per category
     */
    public static function fromSeries(array $series): array
    {
        $stacks = [];
        foreach (array_keys($series[0]->values ?? []) as $category) {
            $stacks[] = self::create(array_map(static fn (Series $item): int|float|null => $item->values[$category], $series));
        }

        return $stacks;
    }

    /**
     * @param list<int|float|null> $values
     */
    private static function create(array $values): self
    {
        $top = $bottom = 0.0;
        $lastPositive = $lastNegative = null;
        $bounds = [];
        $known = 0;

        foreach ($values as $index => $value) {
            $known += null === $value ? 0 : 1;
            if (null === $value || 0.0 === (float) $value) {
                $bounds[] = null;
            } elseif ($value > 0) {
                $bounds[] = [$top, $top += $value];
                $lastPositive = $index;
            } else {
                $bounds[] = [$bottom, $bottom += $value];
                $lastNegative = $index;
            }
        }

        $segments = [];
        foreach ($bounds as $index => $bound) {
            $segments[] = null === $bound ? null : new StackSegment($bound[0], $bound[1], $index === $lastPositive || $index === $lastNegative);
        }

        return new self($segments, $top, $bottom, 0 === $known ? null : $top + $bottom, $known > 0 && $known < \count($values));
    }
}
