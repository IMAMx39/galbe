<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

use Imamx95\Galbe\Theme\ThemeInterface;

/**
 * Vertical bars, single or grouped. Create it with Chart::bar().
 */
final readonly class BarChart implements ChartInterface
{
    private const MAX_SERIES = 6;

    /**
     * @internal
     *
     * @param list<string|\DateTimeImmutable> $labels
     * @param list<Series>                    $series
     *
     * @throws InvalidChartException
     */
    public function __construct(
        public string $title,
        public array $labels = [],
        public array $series = [],
        public NumberFormat $format = new NumberFormat(),
        public ?DateFormat $labelFormat = null,
        public ?ThemeInterface $theme = null,
        public ?string $emptyMessage = null,
        public ?string $description = null,
    ) {
        if ('' === trim($title)) {
            throw new InvalidChartException('A chart title is required: it is used as the accessible name.');
        }
    }

    /**
     * Replaces the labels of the horizontal axis. Array keys are ignored.
     *
     * @param array<int|string|\DateTimeInterface> $labels strings, integers such as years, or dates
     * @param DateFormat|null                      $format required when labels contain dates
     *
     * @throws InvalidChartException
     */
    public function labels(array $labels, ?DateFormat $format = null): self
    {
        return new self($this->title, Labels::normalize($this->title, $labels, null !== $format), $this->series, $this->format, $format, $this->theme, $this->emptyMessage, $this->description);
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

        return $this->with(series: [...$this->series, $added]);
    }

    /**
     * Sets the format of the values. By default, Format::number().
     */
    public function format(NumberFormat $format): self
    {
        return $this->with(format: $format);
    }

    /**
     * Sets the theme of this chart. By default, the one from the configuration.
     */
    public function theme(ThemeInterface $theme): self
    {
        return $this->with(theme: $theme);
    }

    /**
     * Sets the text displayed when there is no value. By default, a message translated by the bundle.
     */
    public function emptyMessage(string $text): self
    {
        return $this->with(emptyMessage: $text);
    }

    /**
     * Sets a text that completes the title for screen readers, for example the main trend.
     */
    public function description(string $text): self
    {
        return $this->with(description: $text);
    }

    /**
     * @internal
     *
     * @return list<string>
     */
    public function formattedLabels(): array
    {
        return array_map(
            fn (string|\DateTimeImmutable $label): string => \is_string($label) ? $label : ($this->labelFormat?->format($label) ?? ''),
            $this->labels,
        );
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

    /**
     * @param list<Series>|null $series
     */
    private function with(?array $series = null, ?NumberFormat $format = null, ?ThemeInterface $theme = null, ?string $emptyMessage = null, ?string $description = null): self
    {
        return new self(
            $this->title,
            $this->labels,
            $series ?? $this->series,
            $format ?? $this->format,
            $this->labelFormat,
            $theme ?? $this->theme,
            $emptyMessage ?? $this->emptyMessage,
            $description ?? $this->description,
        );
    }
}
