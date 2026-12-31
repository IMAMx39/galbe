<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Layout;

/**
 * @internal
 */
final readonly class LegendItem
{
    public function __construct(
        public Text $text,
        public float $swatchX,
        public float $swatchY,
    ) {
    }
}
