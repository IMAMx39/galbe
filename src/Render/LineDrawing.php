<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Layout\CartesianLayout;
use Imamx95\Galbe\Layout\EndLabels;
use Imamx95\Galbe\Layout\Legend;
use Imamx95\Galbe\Layout\Text;
use Imamx95\Galbe\Layout\TextMeasurer;
use Imamx95\Galbe\Model\LineChart;
use Imamx95\Galbe\Model\Series;
use Imamx95\Galbe\Scale\LinearDomain;

/**
 * Draws lines, with their name at the end or in a legend when it does not fit.
 *
 * @internal
 */
final readonly class LineDrawing implements DrawingInterface
{
    private const GAP = 8.0;
    private const DASHES = '2 4';

    /** Largest share of the width given to the labels at the end of the lines. */
    private const MAX_END_LABEL_WIDTH = 0.25;

    /** @var list<Series> series, then the comparison if any */
    private array $all;
    private bool $smooth;
    private bool $area;

    public function __construct(private LineChart $chart, private Canvas $canvas)
    {
        $this->all = $chart->data()->all();
        $this->smooth = $chart->isSmooth() || $canvas->theme->smoothLines;
        $this->area = $chart->hasArea() || $canvas->theme->lineArea;
    }

    public function frame(): Frame
    {
        return Frame::ofSize($this->canvas->size);
    }

    public function draw(): void
    {
        $domain = LinearDomain::fromValues($this->chart->data()->values(), $this->chart->start() ?? 0);
        $baseline = $domain->min <= 0 && $domain->max >= 0 ? 0.0 : $domain->min;

        $labels = $this->endLabels();
        $centers = null;
        if (null !== $labels) {
            $layout = $this->layout($domain, [], $this->endLabelsWidth($labels));
            $centers = $this->endLabelCenters($layout);
        }
        if (null === $labels || null === $centers) {
            $layout = $this->layout($domain, \count($this->all) > 1 ? $this->names() : [], 0.0);
        }

        $this->canvas->grid($layout, $baseline);
        if ($this->area) {
            $this->drawAreas($layout, $layout->values->position($baseline));
        }
        $this->canvas->baseline($layout, $baseline);
        $this->drawLines($layout);
        $this->canvas->texts([...$layout->ticks, ...$layout->labels], $this->canvas->palette->mutedText());
        if (null !== $labels && null !== $centers) {
            $this->drawEndLabels($layout, $labels, $centers);
        }
        $this->canvas->legend(
            $layout->legend,
            array_map($this->color(...), array_keys($this->all)),
            null === $this->chart->data()->comparison ? null : \count($this->all) - 1,
        );
    }

    /**
     * @param list<string> $legend
     */
    private function layout(LinearDomain $domain, array $legend, float $spaceRight): CartesianLayout
    {
        return CartesianLayout::create(
            $domain,
            $this->chart->options()->format->formatTicks($domain->ticks),
            $this->chart->data()->formattedLabels(),
            $legend,
            $this->canvas->size->width(),
            $this->canvas->size->height(),
            $this->canvas->fontSize,
            spaceRight: $spaceRight,
        );
    }

    /**
     * @return list<string>
     */
    private function names(): array
    {
        return array_map(static fn (Series $series): string => $series->name, $this->all);
    }

    private function color(int $index): string
    {
        return $index < \count($this->chart->data()->series) ? $this->canvas->palette->series($index) : $this->canvas->palette->mutedText();
    }

    /**
     * Name of each line, or last value of a single one.
     *
     * @return list<string>|null null when the labels are too wide, or when a series has no value to be labelled
     */
    private function endLabels(): ?array
    {
        if (1 === \count($this->all)) {
            $value = $this->all[0]->values[$this->all[0]->lastKnownIndex()] ?? null;
            $labels = null === $value ? [] : [$this->chart->options()->format->format($value)];
        } else {
            $labels = $this->names();
        }

        foreach ($this->all as $series) {
            if ($series->isEmpty()) {
                return null;
            }
        }

        return $this->endLabelsWidth($labels) <= self::MAX_END_LABEL_WIDTH * $this->canvas->size->width() ? $labels : null;
    }

    /**
     * @param list<string> $labels
     */
    private function endLabelsWidth(array $labels): float
    {
        $width = 0.0;
        foreach ($labels as $label) {
            $width = max($width, TextMeasurer::width($label, $this->canvas->fontSize));
        }

        return self::GAP + $this->endLabelOffset() + $width;
    }

    /**
     * Width of the color mark, which is useless for a single line.
     */
    private function endLabelOffset(): float
    {
        return \count($this->all) > 1 ? Legend::SWATCH + self::GAP / 2 : 0.0;
    }

    /**
     * @return array<int, float>|null
     */
    private function endLabelCenters(CartesianLayout $layout): ?array
    {
        $positions = [];
        foreach ($this->all as $index => $series) {
            $positions[$index] = $layout->values->position($series->values[$series->lastKnownIndex()] ?? 0);
        }

        return EndLabels::spread($positions, $layout->top, $layout->bottom, $this->canvas->fontSize * 1.3);
    }

    /**
     * @param list<string>      $labels
     * @param array<int, float> $centers
     */
    private function drawEndLabels(CartesianLayout $layout, array $labels, array $centers): void
    {
        $x = $layout->right + self::GAP;
        $texts = [];
        foreach ($labels as $index => $label) {
            if (\count($this->all) > 1) {
                $this->canvas->swatch($x, $centers[$index] - Legend::SWATCH / 2, $this->color($index), $index >= \count($this->chart->data()->series));
            }
            $texts[] = new Text($label, $x + $this->endLabelOffset(), Text::centeredBaseline($centers[$index], $this->canvas->fontSize));
        }
        $this->canvas->texts($texts, $this->canvas->palette->text());
    }

    private function drawAreas(CartesianLayout $layout, float $base): void
    {
        foreach ($this->chart->data()->series as $index => $series) {
            foreach ($this->segments($layout, $series) as $points) {
                if (\count($points) > 1) {
                    $this->canvas->svg->empty('path', ['d' => Curve::area($points, $this->smooth, $base), 'fill' => $this->color($index), 'fill-opacity' => 0.12]);
                }
            }
        }
    }

    private function drawLines(CartesianLayout $layout): void
    {
        $svg = $this->canvas->svg;
        $width = $this->canvas->theme->lineWidth;

        // The first series is drawn last, on top of the others.
        foreach (array_reverse($this->all, true) as $index => $series) {
            $color = $this->color($index);
            $isolated = [];
            $svg->start('g', [
                'fill' => 'none',
                'stroke' => $color,
                'stroke-width' => $width,
                'stroke-linejoin' => 'round',
                'stroke-dasharray' => $index < \count($this->chart->data()->series) ? null : self::DASHES,
            ]);
            foreach ($this->segments($layout, $series) as $points) {
                if (1 === \count($points)) {
                    $isolated[] = $points[0];
                } else {
                    $svg->empty('path', ['d' => Curve::path($points, $this->smooth)]);
                }
            }
            $svg->end();

            // A value between two missing ones has no line: a point keeps it visible.
            foreach ($isolated as [$x, $y]) {
                $svg->empty('circle', ['cx' => $x, 'cy' => $y, 'r' => $width * 1.75, 'fill' => $color]);
            }
        }
    }

    /**
     * Groups of consecutive known values: a missing value interrupts the line.
     *
     * @return list<non-empty-list<array{float, float}>>
     */
    private function segments(CartesianLayout $layout, Series $series): array
    {
        $segments = [];
        $current = [];
        foreach ($series->values as $index => $value) {
            if (null !== $value) {
                $current[] = [$layout->categories->center($index), $layout->values->position($value)];
            } elseif ([] !== $current) {
                $segments[] = $current;
                $current = [];
            }
        }
        if ([] !== $current) {
            $segments[] = $current;
        }

        return $segments;
    }
}
