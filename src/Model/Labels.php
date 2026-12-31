<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * @internal
 */
final class Labels
{
    private function __construct()
    {
    }

    /**
     * @param array<mixed> $labels
     *
     * @return list<string>
     *
     * @throws InvalidChartException
     */
    public static function normalize(string $chartTitle, array $labels): array
    {
        $normalized = [];
        foreach (array_values($labels) as $index => $label) {
            if (!\is_string($label) && !\is_int($label)) {
                throw new InvalidChartException(\sprintf('Chart "%s": label #%d must be a string or an integer, %s given.', $chartTitle, $index + 1, get_debug_type($label)));
            }
            $normalized[] = (string) $label;
        }

        return $normalized;
    }
}
