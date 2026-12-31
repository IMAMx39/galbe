<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Shape that can be hatched line by line: PDF engines ignore SVG patterns.
 *
 * @internal
 */
interface ShapeInterface
{
    /**
     * Outline, as the "d" attribute of a path.
     */
    public function path(): string;

    /**
     * @return array{float, float, float, float} left, top, right, bottom
     */
    public function bounds(): array;

    /**
     * Parts of a line inside the shape, as distances from the given point.
     *
     * @param float $dx direction of the line, a unit vector with $dy
     *
     * @return list<array{float, float}>
     */
    public function clip(float $x, float $y, float $dx, float $dy): array;
}
