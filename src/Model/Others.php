<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Chooses what is grouped under "Others" when there are more items than colors.
 *
 * @internal
 */
final class Others
{
    private function __construct()
    {
    }

    /**
     * Splits the items so that the largest ones and "Others" fit in the limit.
     *
     * @param list<int|float> $weights
     *
     * @return array{list<int>, list<int>} indexes to keep and to group, both in the original order
     */
    public static function split(array $weights, int $limit = Dataset::MAX_SERIES): array
    {
        $indexes = array_keys($weights);
        if (\count($weights) <= $limit) {
            return [$indexes, []];
        }

        // The sort is stable: among equal items, the first ones are kept.
        arsort($weights);
        $largest = \array_slice(array_keys($weights), 0, $limit - 1);

        return [
            array_values(array_filter($indexes, static fn (int $index): bool => \in_array($index, $largest, true))),
            array_values(array_filter($indexes, static fn (int $index): bool => !\in_array($index, $largest, true))),
        ];
    }
}
