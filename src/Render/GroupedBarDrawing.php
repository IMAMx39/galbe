<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Layout\CartesianLayout;
use Imamx95\Galbe\Layout\Text;
use Imamx95\Galbe\Layout\TextMeasurer;
use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\Dataset;
use Imamx95\Galbe\Model\NumberFormat;
use Imamx95\Galbe\Scale\CategoryScale;
use Imamx95\Galbe\Scale\LinearDomain;

/**
 * Draws vertical bars, single or grouped.
 *
 * @internal
 */
final readonly class GroupedBarDrawing implements DrawingInterface
{
    public const CATEGORY_GAP = 0.3;
    public const MAX_BAR_WIDTH = 64.0;
    public const VALUE_GAP = 5.0;
    private const SERIES_GAP = 0.1;

    private Dataset $data;
    private NumberFormat $format;

    public function __construct(BarChart $chart, private Canvas $canvas)
    {
        $this->data = $chart->data();
        $this->format = $chart->options()->format;
    }

    public function frame(): Frame
    {
        return Frame::ofSize($this->canvas->size);
    }

    public function draw(): void
    {
        $domain = LinearDomain::fromValues($this->data->values());

        $layout = $this->layout($domain, 0.0, 0.0);
        $showValues = $this->valuesFit($layout);
        if ($showValues) {
            $space = $this->canvas->fontSize + self::VALUE_GAP;
            $layout = $this->layout($domain, $space, $domain->min < 0 ? $space : 0.0);
        }

        $this->canvas->grid($layout, 0.0);
        $this->canvas->plot('columns', $layout->left, $layout->top, $layout->right, $layout->bottom);
        $this->drawBars($layout);
        $this->canvas->baseline($layout, 0.0);
        if ($showValues) {
            $this->drawValues($layout);
        }
        $this->canvas->texts([...$layout->ticks, ...$layout->labels], $this->canvas->palette->mutedText());
        $this->canvas->legend($layout->legend, array_map($this->canvas->palette->series(...), array_keys($this->data->series)));
    }

    private function layout(LinearDomain $domain, float $spaceAbove, float $spaceBelow): CartesianLayout
    {
        $names = [];
        foreach ($this->data->series as $series) {
            $names[] = $series->name;
        }

        return CartesianLayout::create(
            $domain,
            $this->format->formatTicks($domain->ticks),
            $this->data->formattedLabels(),
            \count($names) > 1 ? $names : [],
            $this->canvas->size->width(),
            $this->canvas->size->height(),
            $this->canvas->fontSize,
            self::CATEGORY_GAP,
            $spaceAbove,
            $spaceBelow,
        );
    }

    /**
     * Position of the bars of a category, one per series.
     */
    private function group(CartesianLayout $layout, int $category): CategoryScale
    {
        $count = \count($this->data->series);
        $gap = $count > 1 ? self::SERIES_GAP : 0.0;
        $width = min($layout->categories->bandWidth, $count * self::MAX_BAR_WIDTH);
        $center = $layout->categories->center($category);

        return new CategoryScale($count, $center - $width / 2, $center + $width / 2, $gap);
    }

    /**
     * Values are all displayed or all hidden: a partial display would look like missing data.
     */
    private function valuesFit(CartesianLayout $layout): bool
    {
        // A single bar may use the space between categories, grouped bars may not.
        $available = 1 === \count($this->data->series)
            ? ($layout->right - $layout->left) / $layout->categories->count - self::VALUE_GAP
            : $this->group($layout, 0)->bandWidth * (1 + self::SERIES_GAP);

        foreach ($this->data->values() as $value) {
            if (null !== $value && TextMeasurer::width($this->format->format($value), $this->canvas->fontSize) > $available) {
                return false;
            }
        }

        return true;
    }

    private function drawBars(CartesianLayout $layout): void
    {
        $svg = $this->canvas->svg;
        $zero = $layout->values->position(0);
        $faded = $this->canvas->faded(\count($this->data->series) > 1);

        if ($this->canvas->theme->barTrack) {
            $this->drawTracks($layout);
        }

        foreach ($this->data->series as $index => $series) {
            $svg->start('g', ['fill' => $this->canvas->palette->series($index)]);
            foreach ($series->values as $category => $value) {
                if (null !== $value && 0.0 !== (float) $value) {
                    $group = $this->group($layout, $category);
                    $this->canvas->shape(Bar::vertical(
                        $group->position($index),
                        $group->bandWidth,
                        $zero,
                        $layout->values->position($value),
                        $this->canvas->theme->barRadius,
                    ), $index, $this->data->isFaded($category) ? $faded : []);
                }
            }
            $svg->end();
        }
    }

    /**
     * A missing value has no track, so that it does not look like a zero.
     */
    private function drawTracks(CartesianLayout $layout): void
    {
        foreach ($this->data->series as $index => $series) {
            foreach ($series->values as $category => $value) {
                if (null !== $value) {
                    $group = $this->group($layout, $category);
                    $this->canvas->track(Bar::vertical($group->position($index), $group->bandWidth, $layout->bottom, $layout->top, $this->canvas->theme->barRadius));
                }
            }
        }
    }

    private function drawValues(CartesianLayout $layout): void
    {
        $texts = [];
        foreach ($this->data->series as $index => $series) {
            foreach ($series->values as $category => $value) {
                if (null !== $value) {
                    $y = $layout->values->position($value);
                    $texts[] = new Text(
                        $this->format->format($value),
                        $this->group($layout, $category)->center($index),
                        $value < 0 ? $y + $this->canvas->fontSize : $y - self::VALUE_GAP,
                        'middle',
                        bold: $category === $this->data->highlight,
                    );
                }
            }
        }
        $this->canvas->texts($texts, $this->canvas->palette->text());
    }
}
