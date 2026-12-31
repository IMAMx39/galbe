<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Donut, for a single series. Create it with Chart::donut().
 */
final readonly class DonutChart implements ChartInterface
{
    use CommonOptions;
    use DatasetOptions;

    /**
     * @internal
     */
    public function __construct(
        ChartOptions $options,
        Dataset $data = new Dataset(),
        private ?string $centerLabel = null,
    ) {
        $this->title = $options->title;
        $this->options = $options;
        $this->data = $data;
    }

    /**
     * Sets the text displayed under the total. By default, "Total" translated by the bundle.
     */
    public function centerLabel(string $text): self
    {
        return new self($this->options, $this->data, $text);
    }

    /**
     * @internal
     */
    public function centerText(): ?string
    {
        return $this->centerLabel;
    }

    /**
     * Without any part to show, a donut is empty: this includes a total of zero.
     *
     * @internal
     */
    public function isEmpty(): bool
    {
        return 0.0 === $this->total();
    }

    /**
     * @internal
     */
    public function total(): float
    {
        return (float) array_sum($this->data->values());
    }

    /**
     * @internal
     *
     * @param string|null $others name of the part that groups the smallest ones, null to keep them all
     *
     * @return list<DonutPart>
     *
     * @throws \RangeException if the total is too large
     */
    public function parts(?string $others = null): array
    {
        $total = $this->total();
        if (!is_finite($total)) {
            throw new \RangeException('The range of the values is too large to be represented.');
        }

        $values = array_map(static fn (int|float|null $value): float => (float) $value, $this->data->values());
        $labels = $this->data->formattedLabels();
        [$kept, $grouped] = null === $others ? [array_keys($values), []] : Others::split($values);

        $parts = [];
        foreach ($kept as $index) {
            $parts[] = new DonutPart($labels[$index], $values[$index], $values[$index] / $total, [$index], $this->data->isFaded($index));
        }
        if (null !== $others && [] !== $grouped) {
            $sum = array_sum(array_map(static fn (int $index): float => $values[$index], $grouped));
            $faded = null !== $this->data->highlight && !\in_array($this->data->highlight, $grouped, true);
            $parts[] = new DonutPart($others, $sum, $sum / $total, $grouped, $faded);
        }

        return $parts;
    }

    public function validate(): void
    {
        $this->data->validate($this->title);

        if ($this->data->isEmpty()) {
            return;
        }
        foreach ($this->data->values() as $index => $value) {
            if (null === $value) {
                throw new InvalidChartException(\sprintf('Chart "%s": value #%d is missing, the shares of a donut would be wrong.', $this->title, $index + 1));
            }
        }
    }

    private function withOptions(ChartOptions $options): self
    {
        return new self($options, $this->data, $this->centerLabel);
    }

    private function withData(Dataset $data): self
    {
        $data->validateSingleSeries($this->title, 'donuts');
        foreach ($data->values() as $index => $value) {
            if ($value < 0) {
                throw new InvalidChartException(\sprintf('Chart "%s": value #%d is negative, a donut only accepts positive values.', $this->title, $index + 1));
            }
        }

        return new self($this->options, $data, $this->centerLabel);
    }
}
