<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * @internal
 */
final readonly class DonutPart
{
    /**
     * @param float $share fraction of the total, from 0 to 1
     */
    public function __construct(
        public string $name,
        public float $value,
        public float $share,
        public bool $faded = false,
    ) {
    }
}
