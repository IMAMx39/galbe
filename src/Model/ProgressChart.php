<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Progress of a value towards a target. Create it with Chart::progress().
 */
final readonly class ProgressChart implements ChartInterface
{
    use CommonOptions;

    public int|float $value;
    public int|float $target;

    /**
     * @internal
     *
     * @throws InvalidChartException
     */
    public function __construct(
        ChartOptions $options,
        int|float|string $value,
        int|float|string $target,
    ) {
        $value = Number::parse($value);
        $target = Number::parse($target);
        if (null === $value || null === $target) {
            throw new InvalidChartException(\sprintf('Chart "%s": the value and the target must be finite numbers.', $options->title));
        }
        if ($target <= 0) {
            throw new InvalidChartException(\sprintf('Chart "%s": the target must be greater than zero, %s given.', $options->title, var_export($target, true)));
        }
        if (!is_finite($value / $target)) {
            throw new InvalidChartException(\sprintf('Chart "%s": the target is too small compared to the value.', $options->title));
        }

        $this->value = $value;
        $this->target = $target;
        $this->title = $options->title;
        $this->options = $options;
    }

    /**
     * Share of the target: negative or greater than 1 when the value is.
     *
     * @internal
     */
    public function share(): float
    {
        return (float) ($this->value / $this->target);
    }

    public function isEmpty(): bool
    {
        return false;
    }

    /**
     * There is nothing left to check: the values were when the chart was created.
     */
    public function validate(): void
    {
    }

    private function withOptions(ChartOptions $options): self
    {
        return new self($options, $this->value, $this->target);
    }
}
