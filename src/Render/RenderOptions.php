<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Options of one rendering. Use named arguments: options may be added.
 */
final readonly class RenderOptions
{
    public function __construct(
        public Size $size = Size::Standard,
    ) {
    }
}
