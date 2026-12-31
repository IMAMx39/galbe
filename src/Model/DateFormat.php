<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Date format for labels. Create it with Format::date().
 */
final readonly class DateFormat
{
    /**
     * @internal
     *
     * @throws InvalidChartException
     */
    public function __construct(private string $pattern)
    {
        if ('' === trim($pattern)) {
            throw new InvalidChartException('A date pattern cannot be empty.');
        }
    }

    /**
     * @internal
     */
    public function format(\DateTimeInterface $date): string
    {
        // The offset keeps the local time and, unlike abbreviations such as "Z", is always known to ICU.
        $formatter = new \IntlDateFormatter(
            \Locale::getDefault(),
            \IntlDateFormatter::NONE,
            \IntlDateFormatter::NONE,
            new \DateTimeZone($date->format('P')),
            null,
            $this->pattern,
        );
        $formatted = $formatter->format($date);
        if (false === $formatted) {
            throw new InvalidChartException(\sprintf('The date pattern "%s" cannot be used: %s.', $this->pattern, $formatter->getErrorMessage()));
        }

        return $formatted;
    }
}
