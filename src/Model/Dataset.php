<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Labels and series of a chart.
 *
 * @internal
 */
final readonly class Dataset
{
    /** Number of series colors in a theme. */
    public const MAX_SERIES = 6;

    /**
     * @param list<string|\DateTimeImmutable> $labels
     * @param list<Series>                    $series
     * @param Series|null                     $comparison reference series, drawn apart from the others
     * @param int|null                        $highlight  position of the category to emphasize
     */
    public function __construct(
        public array $labels = [],
        private ?DateFormat $labelFormat = null,
        public array $series = [],
        public ?Series $comparison = null,
        public ?int $highlight = null,
    ) {
    }

    /**
     * @param array<mixed> $labels
     *
     * @throws InvalidChartException
     */
    public function withLabels(string $chartTitle, array $labels, ?DateFormat $format): self
    {
        return new self(Labels::normalize($chartTitle, $labels, null !== $format), $format, $this->series, $this->comparison, $this->highlight);
    }

    /**
     * @param array<mixed> $values
     *
     * @throws InvalidChartException
     */
    public function withSeries(string $chartTitle, string $name, array $values): self
    {
        return new self($this->labels, $this->labelFormat, [...$this->series, $this->create($chartTitle, $name, $values)], $this->comparison, $this->highlight);
    }

    /**
     * @param array<mixed> $values
     *
     * @throws InvalidChartException
     */
    public function withComparison(string $chartTitle, string $name, array $values): self
    {
        if (null !== $this->comparison) {
            throw new InvalidChartException(\sprintf('Chart "%s": only one comparison is accepted, "%s" is already set.', $chartTitle, $this->comparison->name));
        }

        return new self($this->labels, $this->labelFormat, $this->series, $this->create($chartTitle, $name, $values), $this->highlight);
    }

    /**
     * @throws InvalidChartException
     */
    public function withHighlight(string $chartTitle, int $index): self
    {
        if ($index < 0) {
            throw new InvalidChartException(\sprintf('Chart "%s": the highlighted position starts at 0, %d given.', $chartTitle, $index));
        }

        return new self($this->labels, $this->labelFormat, $this->series, $this->comparison, $index);
    }

    /**
     * Series and comparison, in display order.
     *
     * @return list<Series>
     */
    public function all(): array
    {
        return null === $this->comparison ? $this->series : [...$this->series, $this->comparison];
    }

    /**
     * @return list<int|float|null>
     */
    public function values(): array
    {
        return array_merge(...array_map(static fn (Series $series): array => $series->values, $this->all()));
    }

    /**
     * @return list<string>
     */
    public function formattedLabels(): array
    {
        return array_map(
            fn (string|\DateTimeImmutable $label): string => \is_string($label) ? $label : ($this->labelFormat?->format($label) ?? ''),
            $this->labels,
        );
    }

    public function isEmpty(): bool
    {
        foreach ($this->all() as $series) {
            if (!$series->isEmpty()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Checks that series and labels have the same length.
     *
     * @throws InvalidChartException
     */
    public function validate(string $chartTitle): void
    {
        $all = $this->all();
        if ([] === $all) {
            return;
        }

        $first = $all[0];
        $length = \count($first->values);
        foreach ($all as $series) {
            if (\count($series->values) !== $length) {
                throw new InvalidChartException(\sprintf('Chart "%s": series "%s" has %d value(s) but series "%s" has %d.', $chartTitle, $series->name, \count($series->values), $first->name, $length));
            }
        }

        // Without any value this is the empty state: no label is missing.
        if (0 === $length || ([] === $this->labels && $this->isEmpty())) {
            return;
        }

        if (\count($this->labels) !== $length) {
            throw new InvalidChartException(\sprintf('Chart "%s": %d label(s) given for %d value(s) in series "%s".', $chartTitle, \count($this->labels), $length, $first->name));
        }

        if ($this->highlight >= $length) {
            throw new InvalidChartException(\sprintf('Chart "%s": position %d cannot be highlighted, the last one is %d.', $chartTitle, $this->highlight, $length - 1));
        }
    }

    /**
     * Whether a category gives way to the highlighted one.
     */
    public function isFaded(int $category): bool
    {
        return null !== $this->highlight && $this->highlight !== $category;
    }

    /**
     * @throws InvalidChartException
     */
    public function validateSeriesCount(string $chartTitle, string $type): void
    {
        if (\count($this->series) > self::MAX_SERIES) {
            throw new InvalidChartException(\sprintf('Chart "%s": %d series given, %s accept at most %d.', $chartTitle, \count($this->series), $type, self::MAX_SERIES));
        }
    }

    /**
     * @throws InvalidChartException
     */
    public function validateSingleSeries(string $chartTitle, string $type): void
    {
        if (\count($this->series) > 1) {
            throw new InvalidChartException(\sprintf('Chart "%s": %s accept a single series, "%s" cannot be added.', $chartTitle, $type, $this->series[1]->name));
        }
    }

    /**
     * @param array<mixed> $values
     */
    private function create(string $chartTitle, string $name, array $values): Series
    {
        $created = Series::create($chartTitle, $name, $values);
        foreach ($this->all() as $series) {
            if ($series->name === $name) {
                throw new InvalidChartException(\sprintf('Chart "%s": series "%s" already exists.', $chartTitle, $name));
            }
        }

        return $created;
    }
}
