<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Vertical bars: single, grouped or stacked. Create it with Chart::bar().
 */
final readonly class BarChart implements ChartInterface
{
    use CommonOptions;
    use DatasetOptions;

    /**
     * @internal
     */
    public function __construct(
        ChartOptions $options,
        Dataset $data = new Dataset(),
        private bool $stacked = false,
    ) {
        $this->title = $options->title;
        $this->options = $options;
        $this->data = $data;
    }

    /**
     * Stacks the series instead of grouping them, and displays the total.
     */
    public function stacked(): self
    {
        return new self($this->options, $this->data, true);
    }

    /**
     * @internal
     */
    public function isStacked(): bool
    {
        return $this->stacked;
    }

    public function validate(): void
    {
        $this->data->validate($this->title);
        if (!$this->stacked) {
            $this->data->validateSeriesCount($this->title, 'grouped bars');
        }
    }

    private function withOptions(ChartOptions $options): self
    {
        return new self($options, $this->data, $this->stacked);
    }

    private function withData(Dataset $data): self
    {
        return new self($this->options, $data, $this->stacked);
    }
}
