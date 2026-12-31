<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Small line without axes, to place next to a text. Create it with Chart::sparkline().
 */
final readonly class SparklineChart implements ChartInterface
{
    use CommonOptions;

    /**
     * @internal
     */
    public function __construct(ChartOptions $options, private Series $series)
    {
        $this->title = $options->title;
        $this->options = $options;
    }

    /**
     * @internal
     *
     * @return list<int|float|null>
     */
    public function values(): array
    {
        return $this->series->values;
    }

    /**
     * @internal
     */
    public function lastKnownIndex(): ?int
    {
        return $this->series->lastKnownIndex();
    }

    public function isEmpty(): bool
    {
        return $this->series->isEmpty();
    }

    /**
     * There is nothing left to check: the values were when the chart was created.
     */
    public function validate(): void
    {
    }

    private function withOptions(ChartOptions $options): self
    {
        return new self($options, $this->series);
    }
}
