<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Scale;

/**
 * Étendue d'un axe de valeurs, élargie à des graduations rondes.
 *
 * Le pas vaut 1, 2 ou 5 fois une puissance de 10. Il y a toujours 3 à 6
 * graduations, et la première et la dernière sont les bornes de l'axe.
 *
 * @internal
 */
final readonly class LinearDomain
{
    private const MAX_INTERVALS = 5;

    /** En dessous, l'écart est trop petit pour être gradué sans erreur d'arrondi. */
    private const MIN_RELATIVE_RANGE = 1e-9;
    private const MIN_RANGE = 1e-300;

    /** Évite une graduation de trop quand une valeur dépasse d'une erreur d'arrondi. */
    private const TOLERANCE = 1e-9;

    public float $min;
    public float $max;

    /**
     * @param non-empty-list<float> $ticks graduations, en ordre croissant
     */
    private function __construct(public array $ticks)
    {
        $this->min = $ticks[0];
        $this->max = $ticks[\count($ticks) - 1];
    }

    /**
     * @param array<int|float|null> $values valeurs finies ; null est ignoré
     * @param int|float             $base   valeur toujours visible sur l'axe, zéro sauf demande explicite
     *
     * @throws \RangeException si l'écart entre les valeurs dépasse la capacité d'un flottant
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
            throw new \RangeException('L\'écart entre les valeurs est trop grand pour être représenté.');
        }

        return new self(self::ticks($min, $max));
    }

    /**
     * Prend le plus petit pas rond qui donne au plus 5 intervalles. Le pas
     * précédent en donnait au moins 6 et deux pas voisins sont dans un rapport
     * de 2,5 au plus : il reste donc toujours au moins 2 intervalles.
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
                        throw new \RangeException('L\'écart entre les valeurs est trop grand pour être représenté.');
                    }

                    return $ticks;
                }
            }
            ++$exponent;
        }
    }

    /**
     * Diviser par 10 donne 0.3 là où multiplier par 0.1 donne 0.30000000000000004.
     */
    private static function multiple(int $factor, int $exponent): float
    {
        return $exponent < 0 ? $factor / 10.0 ** -$exponent : $factor * 10.0 ** $exponent;
    }
}
