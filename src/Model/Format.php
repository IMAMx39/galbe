<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Entry point for value and label formats.
 *
 * Formats follow the default PHP locale, which Symfony sets on each request.
 */
final class Format
{
    private function __construct()
    {
    }

    /**
     * @param int|null $decimals fixed number of decimals; by default up to 2, without trailing zeros
     *
     * @throws InvalidChartException
     */
    public static function number(?int $decimals = null): NumberFormat
    {
        return NumberFormat::number($decimals);
    }

    /**
     * @param string   $currency ISO 4217 code, for example EUR
     * @param int|null $decimals fixed number of decimals; by default those of the currency, or up to 1 when compact
     * @param bool     $compact  shortens large amounts, for example "1.2 M €"
     *
     * @throws InvalidChartException
     */
    public static function currency(string $currency, ?int $decimals = null, bool $compact = false): NumberFormat
    {
        return NumberFormat::currency($currency, $decimals, $compact);
    }

    /**
     * Formats a fraction: 0.25 gives "25%".
     *
     * @param int|null $decimals fixed number of decimals; none by default
     *
     * @throws InvalidChartException
     */
    public static function percent(?int $decimals = null): NumberFormat
    {
        return NumberFormat::percent($decimals);
    }

    /**
     * Formats labels, not values.
     *
     * @param string $pattern ICU pattern, for example "MMM y"; this is not the syntax of date()
     *
     * @throws InvalidChartException
     */
    public static function date(string $pattern): DateFormat
    {
        return new DateFormat($pattern);
    }
}
