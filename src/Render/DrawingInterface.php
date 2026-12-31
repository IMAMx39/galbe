<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Draws one type of chart. The chart must be valid and not empty.
 *
 * @internal
 */
interface DrawingInterface
{
    /**
     * Dimensions of the chart, which may exceed those of its size.
     */
    public function frame(): Frame;

    /**
     * @throws \RangeException if the range of the values is too large
     */
    public function draw(): void;
}
