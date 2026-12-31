<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Methods shared by the charts made of labels and series. Each one returns a copy.
 *
 * @internal
 */
trait DatasetOptions
{
    private readonly Dataset $data;

    /**
     * Replaces the labels. Array keys are ignored.
     *
     * @param array<int|string|\DateTimeInterface> $labels strings, integers such as years, or dates
     * @param DateFormat|null                      $format required when labels contain dates
     *
     * @throws InvalidChartException
     */
    public function labels(array $labels, ?DateFormat $format = null): self
    {
        return $this->withData($this->data->withLabels($this->title, $labels, $format));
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
        return $this->withData($this->data->withSeries($this->title, $name, $values));
    }

    /**
     * Emphasizes one category and fades the others.
     *
     * @param int $index position of the category, starting at 0
     *
     * @throws InvalidChartException
     */
    public function highlight(int $index): self
    {
        return $this->withData($this->data->withHighlight($this->title, $index));
    }

    /**
     * @internal
     */
    public function data(): Dataset
    {
        return $this->data;
    }

    /**
     * @internal
     */
    public function isEmpty(): bool
    {
        return $this->data->isEmpty();
    }

    /**
     * @throws InvalidChartException
     */
    abstract private function withData(Dataset $data): self;
}
