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

    /**
     * Fixed dimensions, small enough for a line of text or a table cell.
     */
    public static function sparkline(Size $size): self
    {
        return match ($size) {
            Size::Compact => new self(80.0, 24.0, false),
            Size::Standard => new self(120.0, 32.0, false),
            Size::Large => new self(200.0, 48.0, false),
        };
    }
}
