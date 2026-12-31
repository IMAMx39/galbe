<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Suite de valeurs nommée. `null` signifie « valeur manquante ».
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
            throw new InvalidChartException(\sprintf('Graphique « %s » : le nom d\'une série ne peut pas être vide.', $chartTitle));
        }

        $normalized = [];
        foreach (array_values($values) as $index => $value) {
            $normalized[] = self::normalize($chartTitle, $name, $index + 1, $value);
        }

        return new self($name, $normalized);
    }

    public function isEmpty(): bool
    {
        foreach ($this->values as $value) {
            if (null !== $value) {
                return false;
            }
        }

        return true;
    }

    private static function normalize(string $chartTitle, string $name, int $position, mixed $value): int|float|null
    {
        // Doctrine renvoie les colonnes « decimal » sous forme de chaînes.
        $number = \is_string($value) && is_numeric($value) ? $value + 0 : $value;

        if (null === $number || \is_int($number) || (\is_float($number) && is_finite($number))) {
            return $number;
        }

        throw new InvalidChartException(\sprintf('Graphique « %s », série « %s » : la valeur n° %d doit être un nombre fini ou null, %s reçu.', $chartTitle, $name, $position, \is_scalar($value) ? var_export($value, true) : get_debug_type($value)));
    }
}
