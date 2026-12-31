<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Texts written by the bundle itself, already translated.
 *
 * @internal
 */
final readonly class Messages
{
    public function __construct(
        public string $empty = 'No data',
        public string $category = 'Category',
        public string $missing = 'Missing',
    ) {
    }
}
