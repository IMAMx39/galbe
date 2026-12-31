<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Horizontal bars, for a single series. Create it with Chart::horizontalBar().
 */
final readonly class HorizontalBarChart implements ChartInterface
{
    use CommonOptions;
    use DatasetOptions;

    /**
     * @internal
     */
    public function __construct(ChartOptions $options, Dataset $data = new Dataset())
    {
        $this->title = $options->title;
        $this->options = $options;
        $this->data = $data;
    }

    public function validate(): void
    {
        $this->data->validate($this->title);
    }

    private function withOptions(ChartOptions $options): self
    {
        return new self($options, $this->data);
    }

    private function withData(Dataset $data): self
    {
        $data->validateSingleSeries($this->title, 'horizontal bars');

        return new self($this->options, $data);
    }
}
