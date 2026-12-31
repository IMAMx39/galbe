<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Named list of values. `null` means "missing value".
 */
final readonly class Series
{
    /**
     * @param list<int|float|null> $values
     */
    private function __construct(
        public string $name,
        public array $values,
    ) {
    }

    /**
     * @internal
     *
     * @param array<mixed> $values
     *
     * @throws InvalidChartException
     */
    public static function create(string $chartTitle, string $name, array $values): self
    {
        if ('' === trim($name)) {
            throw new InvalidChartException(\sprintf('Chart "%s": a series name cannot be empty.', $chartTitle));
        }

        $normalized = [];
        foreach (array_values($values) as $index => $value) {
            $normalized[] = self::normalize($chartTitle, $name, $index + 1, $value);
        }

        return new self($name, $normalized);
    }

    public function isEmpty(): bool
    {
        return null === $this->lastKnownIndex();
    }

    /**
     * @internal
     */
    public function lastKnownIndex(): ?int
    {
        for ($index = \count($this->values) - 1; $index >= 0; --$index) {
            if (null !== $this->values[$index]) {
                return $index;
            }
        }

        return null;
    }

    private static function normalize(string $chartTitle, string $name, int $position, mixed $value): int|float|null
    {
        // Doctrine returns "decimal" columns as strings.
        $number = \is_string($value) && is_numeric($value) ? $value + 0 : $value;

        if (null === $number || \is_int($number) || (\is_float($number) && is_finite($number))) {
            return $number;
        }

        throw new InvalidChartException(\sprintf('Chart "%s", series "%s": value #%d must be a finite number or null, %s given.', $chartTitle, $name, $position, \is_scalar($value) ? var_export($value, true) : get_debug_type($value)));
    }
}
