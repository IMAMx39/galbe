<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Options of one rendering. Use named arguments: options may be added.
 */
final readonly class RenderOptions
{
    /**
     * @param bool $dark  uses the dark version of the theme
     * @param bool $print black and white, with hatches and markers; takes precedence over $dark
     */
    public function __construct(
        public Size $size = Size::Standard,
        public bool $dark = false,
        public bool $print = false,
    ) {
    }
}
