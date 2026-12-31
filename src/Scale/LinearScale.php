<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Scale;

/**
 * Converts a value to a position, in pixels.
 *
 * For a vertical axis, `$start` is at the bottom, so greater than `$end`: in an
 * SVG, y coordinates increase downwards.
 *
 * @internal
 */
final readonly class LinearScale
{
    /**
     * @param float $start position of the lower bound of the domain
     * @param float $end   position of the upper bound of the domain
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
