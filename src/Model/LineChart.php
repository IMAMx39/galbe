<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * One or more lines. Create it with Chart::line().
 */
final readonly class LineChart implements ChartInterface
{
    use CommonOptions;
    use DatasetOptions;

    /**
     * @internal
     */
    public function __construct(
        ChartOptions $options,
        Dataset $data = new Dataset(),
        private ?bool $area = null,
        private ?bool $smooth = null,
        private int|float|null $start = null,
    ) {
        $this->title = $options->title;
        $this->options = $options;
        $this->data = $data;
    }

    /**
     * Fills the area under the lines. By default, the theme decides.
     */
    public function area(bool $area = true): self
    {
        return new self($this->options, $this->data, $area, $this->smooth, $this->start);
    }

    /**
     * Smooths the lines. A smoothed line never goes beyond the values. By default, the theme decides.
     */
    public function smooth(bool $smooth = true): self
    {
        return new self($this->options, $this->data, $this->area, $smooth, $this->start);
    }

    /**
     * Adds a dashed reference line, for example the previous year. Only one is accepted.
     *
     * @param array<int|float|string|null> $values numbers, numeric strings, or null for a missing value
     *
     * @throws InvalidChartException
     */
    public function compareTo(string $name, array $values): self
    {
        return $this->withData($this->data->withComparison($this->title, $name, $values));
    }

    /**
     * Starts the axis at a value other than zero. The axis may start slightly lower, on a round tick.
     *
     * @param int|float|string $value number or numeric string
     *
     * @throws InvalidChartException
     */
    public function startAt(int|float|string $value): self
    {
        $start = Number::parse($value);
        if (null === $start) {
            throw new InvalidChartException(\sprintf('Chart "%s": the start of the axis must be a finite number.', $this->title));
        }

        return new self($this->options, $this->data, $this->area, $this->smooth, $start);
    }

    /**
     * @internal
     *
     * @return bool|null null leaves the choice to the theme
     */
    public function hasArea(): ?bool
    {
        return $this->area;
    }

    /**
     * @internal
     *
     * @return bool|null null leaves the choice to the theme
     */
    public function isSmooth(): ?bool
    {
        return $this->smooth;
    }

    /**
     * @internal
     */
    public function start(): int|float|null
    {
        return $this->start;
    }

    public function validate(): void
    {
        $this->data->validate($this->title);
        $this->data->validateSeriesCount($this->title, 'lines');

        foreach (null === $this->start ? [] : $this->data->all() as $series) {
            foreach ($series->values as $value) {
                if (null !== $value && $value < $this->start) {
                    throw new InvalidChartException(\sprintf('Chart "%s": series "%s" has the value %s, below the start of the axis %s.', $this->title, $series->name, var_export($value, true), var_export($this->start, true)));
                }
            }
        }
    }

    private function withOptions(ChartOptions $options): self
    {
        return new self($options, $this->data, $this->area, $this->smooth, $this->start);
    }

    private function withData(Dataset $data): self
    {
        return new self($this->options, $data, $this->area, $this->smooth, $this->start);
    }
}
