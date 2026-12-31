<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Numbers given by an application.
 *
 * @internal
 */
final class Number
{
    private function __construct()
    {
    }

    /**
     * Converts numeric strings: Doctrine returns "decimal" columns as strings.
     *
     * @return int|float|null null if the value is not a finite number
     */
    public static function parse(mixed $value): int|float|null
    {
        $number = \is_string($value) && is_numeric($value) ? $value + 0 : $value;

        return \is_int($number) || (\is_float($number) && is_finite($number)) ? $number : null;
    }
}
