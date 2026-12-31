<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Number format for values. Create it with Format::number(), currency() or percent().
 */
final readonly class NumberFormat
{
    private const MAX_DECIMALS = 10;

    /** Enough to write any round tick exactly. */
    private const MAX_TICK_DECIMALS = 20;

    /**
     * Without arguments, this is the default format: up to 2 decimals.
     *
     * @internal use Format
     *
     * @param string   $unit            ICU number skeleton of the unit, without the precision
     * @param string   $precision       ICU precision used when no number of decimals is requested
     * @param int      $defaultDecimals decimals of a tick that is not a whole number, at least
     * @param int|null $decimals        requested number of decimals
     */
    public function __construct(
        private string $unit = '',
        private string $precision = '.##',
        private int $defaultDecimals = 0,
        private ?int $decimals = null,
        private bool $compact = false,
    ) {
        if (null !== $decimals && ($decimals < 0 || $decimals > self::MAX_DECIMALS)) {
            throw new InvalidChartException(\sprintf('The number of decimals must be between 0 and %d, %d given.', self::MAX_DECIMALS, $decimals));
        }
    }

    /**
     * @internal
     */
    public static function number(?int $decimals): self
    {
        return new self(decimals: $decimals);
    }

    /**
     * @internal
     */
    public static function currency(string $currency, ?int $decimals, bool $compact): self
    {
        // The code is written in an ICU skeleton: nothing else may go through.
        if (1 !== preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw new InvalidChartException(\sprintf('A currency must be a three-letter ISO 4217 code such as EUR, "%s" given.', $currency));
        }

        if ($compact) {
            return new self('compact-short currency/'.$currency, self::upTo(1), 0, $decimals, true);
        }

        $formatter = new \NumberFormatter('en', \NumberFormatter::CURRENCY);
        $formatter->setTextAttribute(\NumberFormatter::CURRENCY_CODE, $currency);
        $currencyDecimals = (int) $formatter->getAttribute(\NumberFormatter::MAX_FRACTION_DIGITS);

        return new self('currency/'.$currency, self::exactly($currencyDecimals), $currencyDecimals, $decimals);
    }

    /**
     * @internal
     */
    public static function percent(?int $decimals): self
    {
        return new self('percent scale/100', self::exactly(0), 0, $decimals);
    }

    /**
     * @internal
     */
    public function format(int|float $value): string
    {
        return $this->apply($value, null === $this->decimals ? $this->precision : self::exactly($this->decimals));
    }

    /**
     * Formats the ticks of an axis with enough decimals to be exact, even when
     * fewer are requested: two ticks never share the same text.
     *
     * @internal
     *
     * @param list<float> $ticks
     *
     * @return list<string>
     */
    public function formatTicks(array $ticks): array
    {
        $needed = $this->neededDecimals($ticks);
        $decimals = max($needed, $this->decimals ?? ($needed > 0 ? $this->defaultDecimals : 0));

        // Compact ticks mix units: "500 k" next to "1.5 M" reads better than "500.0 k".
        $precision = $this->compact && null === $this->decimals ? self::upTo($decimals) : self::exactly($decimals);

        return array_map(fn (float $tick): string => $this->apply($tick, $precision), $ticks);
    }

    /**
     * @param list<float> $ticks
     */
    private function neededDecimals(array $ticks): int
    {
        $needed = 0;
        foreach ($ticks as $tick) {
            $exact = $this->apply($tick, self::upTo(self::MAX_TICK_DECIMALS));
            while ($needed < self::MAX_TICK_DECIMALS && $this->apply($tick, self::upTo($needed)) !== $exact) {
                ++$needed;
            }
        }

        return $needed;
    }

    private function apply(int|float $value, string $precision): string
    {
        $formatter = new \MessageFormatter(\Locale::getDefault(), \sprintf('{0,number,:: %s %s rounding-mode-half-up}', $this->unit, $precision));
        $formatted = $formatter->format([(float) $value]);

        // A small negative value rounded to zero must not read "-0".
        if ($value < 0 && $formatted === $formatter->format([-0.0])) {
            $formatted = $formatter->format([0.0]);
        }

        if (false === $formatted) {
            throw new \RuntimeException(\sprintf('The number cannot be formatted: %s.', $formatter->getErrorMessage()));
        }

        return $formatted;
    }

    private static function exactly(int $decimals): string
    {
        return 0 === $decimals ? 'precision-integer' : '.'.str_repeat('0', $decimals);
    }

    private static function upTo(int $decimals): string
    {
        return 0 === $decimals ? 'precision-integer' : '.'.str_repeat('#', $decimals);
    }
}
