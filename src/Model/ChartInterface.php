<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Common type of all charts.
 *
 * Use it to accept any chart. Applications must not implement it: methods may
 * be added.
 */
interface ChartInterface
{
    /**
     * Checks the consistency of the whole chart, just before display or export.
     *
     * @internal
     *
     * @throws InvalidChartException
     */
    public function validate(): void;

    /**
     * @internal
     */
    public function options(): ChartOptions;

    /**
     * Tells whether there is no value to draw.
     *
     * @internal
     */
    public function isEmpty(): bool;
}
