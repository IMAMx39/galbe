<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Dimensions of the SVG.
 *
 * @internal
 */
final readonly class Frame
{
    /**
     * @param bool $fluid whether the chart has a background and fills its container
     */
    public function __construct(
        public float $width,
        public float $height,
        public bool $fluid = true,
    ) {
    }

    public static function ofSize(Size $size): self
    {
        return new self($size->width(), $size->height());
    }
}
