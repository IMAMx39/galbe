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
     * @param bool         $dates  whether dates are accepted, which requires a date format
     *
     * @return list<string|\DateTimeImmutable>
     *
     * @throws InvalidChartException
     */
    public static function normalize(string $chartTitle, array $labels, bool $dates = false): array
    {
        $normalized = [];
        foreach (array_values($labels) as $index => $label) {
            if ($label instanceof \DateTimeInterface) {
                if (!$dates) {
                    throw new InvalidChartException(\sprintf('Chart "%s": label #%d is a date, pass Format::date() as the second argument of labels().', $chartTitle, $index + 1));
                }
                $normalized[] = \DateTimeImmutable::createFromInterface($label);
            } elseif (\is_string($label) || \is_int($label)) {
                $normalized[] = (string) $label;
            } else {
                throw new InvalidChartException(\sprintf('Chart "%s": label #%d must be a string, an integer or a date, %s given.', $chartTitle, $index + 1, get_debug_type($label)));
            }
        }

        return $normalized;
    }
}
