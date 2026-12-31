<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Part of a stack, from the zero side to the outer side.
 *
 * @internal
 */
final readonly class StackSegment
{
    /**
     * @param bool $outer whether no other segment lies further from zero
     */
    public function __construct(
        public float $from,
        public float $to,
        public bool $outer,
    ) {
    }
}
