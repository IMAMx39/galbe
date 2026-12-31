<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Scale;

/**
 * Splits categories into bands of equal width, in pixels.
 *
 * A bar fills the band, a line point sits at its center. For grouped bars, a
 * second scale divides the band between the series.
 *
 * @internal
 */
final readonly class CategoryScale
{
    public float $bandWidth;
    private float $step;

    /**
     * @param int   $count number of categories
     * @param float $start start of the area
     * @param float $end   end of the area, after the start
     * @param float $gap   share of each slot left empty, from 0 to 1 excluded,
     *                     split evenly between both sides of the band
     */
    public function __construct(
        public int $count,
        private float $start,
        float $end,
        float $gap = 0.0,
    ) {
        if ($count < 1) {
            throw new \InvalidArgumentException(\sprintf('At least one category is required, %d given.', $count));
        }
        if (!($end > $start)) {
            throw new \InvalidArgumentException('The end of the area must be after its start.');
        }
        if (!($gap >= 0.0 && $gap < 1.0)) {
            throw new \InvalidArgumentException('The gap must be between 0 included and 1 excluded.');
        }

        $this->step = ($end - $start) / $count;
        $this->bandWidth = $this->step * (1.0 - $gap);
    }

    /**
     * Start of the band.
     */
    public function position(int $index): float
    {
        return $this->center($index) - $this->bandWidth / 2;
    }

    public function center(int $index): float
    {
        if ($index < 0 || $index >= $this->count) {
            throw new \OutOfRangeException(\sprintf('Category %d does not exist, there are %d.', $index, $this->count));
        }

        return $this->start + $this->step * ($index + 0.5);
    }

    /**
     * Divides a band, for example between the series of grouped bars.
     */
    public function subdivide(int $index, int $count, float $gap = 0.0): self
    {
        $position = $this->position($index);

        return new self($count, $position, $position + $this->bandWidth, $gap);
    }
}
