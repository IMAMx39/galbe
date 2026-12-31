<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Scale;

/**
 * Convertit une valeur en position, en pixels.
 *
 * Pour un axe vertical, `$start` est en bas, donc plus grand que `$end` :
 * dans un SVG, les ordonnées augmentent vers le bas.
 *
 * @internal
 */
final readonly class LinearScale
{
    /**
     * @param float $start position de la borne basse du domaine
     * @param float $end   position de la borne haute du domaine
     */
    public function __construct(
        public LinearDomain $domain,
        private float $start,
        private float $end,
    ) {
    }

    public function position(int|float $value): float
    {
        $ratio = ($value - $this->domain->min) / ($this->domain->max - $this->domain->min);

        return $this->start + $ratio * ($this->end - $this->start);
    }
}
