<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * @internal
 */
final readonly class DonutPart
{
    /**
     * @param float               $share fraction of the total, from 0 to 1
     * @param non-empty-list<int> $rows  positions of the values, several for a group
     */
    public function __construct(
        public string $name,
        public float $value,
        public float $share,
        public array $rows,
        public bool $faded = false,
    ) {
    }
}
