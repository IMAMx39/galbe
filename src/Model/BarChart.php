<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Vertical bars, single or grouped. Create it with Chart::bar().
 */
final readonly class BarChart implements ChartInterface
{
    private const MAX_SERIES = 6;

    /**
     * @internal
     *
     * @param list<string> $labels
     * @param list<Series> $series
     *
     * @throws InvalidChartException
     */
    public function __construct(
        public string $title,
        public array $labels = [],
        public array $series = [],
    ) {
        if ('' === trim($title)) {
            throw new InvalidChartException('A chart title is required: it is used as the accessible name.');
        }
    }

    /**
     * Replaces the labels of the horizontal axis. Array keys are ignored.
     *
     * @param array<int|string> $labels strings or integers, for example years
     *
     * @throws InvalidChartException
     */
    public function labels(array $labels): self
    {
        return new self($this->title, Labels::normalize($this->title, $labels), $this->series);
    }

    /**
     * Adds a series. Array keys are ignored.
     *
     * @param array<int|float|string|null> $values numbers, numeric strings, or null for a missing value
     *
     * @throws InvalidChartException
     */
    public function series(string $name, array $values): self
    {
        $added = Series::create($this->title, $name, $values);
        foreach ($this->series as $series) {
            if ($series->name === $name) {
                throw new InvalidChartException(\sprintf('Chart "%s": series "%s" already exists.', $this->title, $name));
            }
        }

        return new self($this->title, $this->labels, [...$this->series, $added]);
    }

    public function validate(): void
    {
        if ([] === $this->series) {
            return;
        }

        if (\count($this->series) > self::MAX_SERIES) {
            throw new InvalidChartException(\sprintf('Chart "%s": %d series given, grouped bars accept at most %d.', $this->title, \count($this->series), self::MAX_SERIES));
        }

        $first = $this->series[0];
        $length = \count($first->values);
        foreach ($this->series as $series) {
            if (\count($series->values) !== $length) {
                throw new InvalidChartException(\sprintf('Chart "%s": series "%s" has %d value(s) but series "%s" has %d.', $this->title, $series->name, \count($series->values), $first->name, $length));
            }
        }

        // Without any value this is the empty state: no label is missing.
        if (0 === $length || ([] === $this->labels && $this->isEmpty())) {
            return;
        }

        if (\count($this->labels) !== $length) {
            throw new InvalidChartException(\sprintf('Chart "%s": %d label(s) given for %d value(s) in series "%s".', $this->title, \count($this->labels), $length, $first->name));
        }
    }

    public function isEmpty(): bool
    {
        foreach ($this->series as $series) {
            if (!$series->isEmpty()) {
                return false;
            }
        }

        return true;
    }
}
