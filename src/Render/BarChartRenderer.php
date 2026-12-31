<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Layout\CartesianLayout;
use Imamx95\Galbe\Layout\Legend;
use Imamx95\Galbe\Layout\Text;
use Imamx95\Galbe\Layout\TextMeasurer;
use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Scale\CategoryScale;
use Imamx95\Galbe\Scale\LinearDomain;
use Imamx95\Galbe\Theme\ThemeDefinition;

/**
 * Draws vertical bars, single or grouped. The chart must be valid and not empty.
 *
 * @internal
 */
final readonly class BarChartRenderer
{
    private const CATEGORY_GAP = 0.3;
    private const SERIES_GAP = 0.1;
    private const MAX_BAR_WIDTH = 64.0;
    private const VALUE_GAP = 5.0;

    private float $fontSize;

    public function __construct(
        private BarChart $chart,
        private ThemeDefinition $theme,
        private Palette $palette,
        private Size $size,
    ) {
        $this->fontSize = $size->fontSize();
    }

    /**
     * @throws \RangeException if the range of the values is too large
     */
    public function draw(Markup $svg): void
    {
        $values = [];
        foreach ($this->chart->series as $series) {
            $values = [...$values, ...$series->values];
        }
        $domain = LinearDomain::fromValues($values);

        $layout = $this->layout($domain, 0.0, 0.0);
        $showValues = $this->valuesFit($layout);
        if ($showValues) {
            $space = $this->fontSize + self::VALUE_GAP;
            $layout = $this->layout($domain, $space, $domain->min < 0 ? $space : 0.0);
        }

        $this->drawAxes($svg, $layout);
        $this->drawBars($svg, $layout);
        $this->drawBaseline($svg, $layout);
        if ($showValues) {
            $this->drawValues($svg, $layout);
        }
        $this->drawTexts($svg, [...$layout->ticks, ...$layout->labels], $this->palette->mutedText());
        $this->drawLegend($svg, $layout->legend);
    }

    private function layout(LinearDomain $domain, float $spaceAbove, float $spaceBelow): CartesianLayout
    {
        $names = [];
        foreach ($this->chart->series as $series) {
            $names[] = $series->name;
        }

        return CartesianLayout::create(
            $domain,
            $this->chart->format->formatTicks($domain->ticks),
            $this->chart->formattedLabels(),
            \count($names) > 1 ? $names : [],
            $this->size->width(),
            $this->size->height(),
            $this->fontSize,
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
        $count = \count($this->chart->series);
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
        $count = \count($this->chart->series);
        // A single bar may use the space between categories, grouped bars may not.
        $available = 1 === $count
            ? ($layout->right - $layout->left) / $layout->categories->count - self::VALUE_GAP
            : $this->group($layout, 0)->bandWidth * (1 + self::SERIES_GAP);

        foreach ($this->chart->series as $series) {
            foreach ($series->values as $value) {
                if (null !== $value && TextMeasurer::width($this->chart->format->format($value), $this->fontSize) > $available) {
                    return false;
                }
            }
        }

        return true;
    }

    private function drawAxes(Markup $svg, CartesianLayout $layout): void
    {
        if (!$this->theme->showGrid) {
            return;
        }

        $svg->start('g', ['stroke' => $this->palette->grid(), 'stroke-width' => 1]);
        foreach ($layout->values->domain->ticks as $tick) {
            if (0.0 !== $tick) {
                $this->drawHorizontalLine($svg, $layout, $tick);
            }
        }
        $svg->end();
    }

    private function drawBaseline(Markup $svg, CartesianLayout $layout): void
    {
        $svg->start('g', ['stroke' => $this->palette->baseline(), 'stroke-width' => 1]);
        $this->drawHorizontalLine($svg, $layout, 0.0);
        $svg->end();
    }

    private function drawHorizontalLine(Markup $svg, CartesianLayout $layout, float $value): void
    {
        $y = $layout->values->position($value);
        $svg->empty('line', ['x1' => $layout->left, 'y1' => $y, 'x2' => $layout->right, 'y2' => $y]);
    }

    private function drawBars(Markup $svg, CartesianLayout $layout): void
    {
        $zero = $layout->values->position(0);

        foreach ($this->chart->series as $index => $series) {
            $svg->start('g', ['fill' => $this->palette->series($index)]);
            foreach ($series->values as $category => $value) {
                if (null !== $value && 0.0 !== (float) $value) {
                    $group = $this->group($layout, $category);
                    $svg->empty('path', ['d' => $this->barPath(
                        $group->position($index),
                        $group->bandWidth,
                        $zero,
                        $layout->values->position($value),
                    )]);
                }
            }
            $svg->end();
        }
    }

    /**
     * Bar from the zero line to its value, with rounded corners on the value side only.
     */
    private function barPath(float $x, float $width, float $zero, float $end): string
    {
        $height = abs($end - $zero);
        $radius = min($this->theme->barRadius, $width / 2, $height);
        $direction = $end < $zero ? 1 : -1;

        $n = Markup::number(...);
        $path = 'M'.$n($x).' '.$n($zero).'V'.$n($end + $direction * $radius);
        if ($radius > 0) {
            $path .= 'Q'.$n($x).' '.$n($end).' '.$n($x + $radius).' '.$n($end);
        }
        $path .= 'H'.$n($x + $width - $radius);
        if ($radius > 0) {
            $path .= 'Q'.$n($x + $width).' '.$n($end).' '.$n($x + $width).' '.$n($end + $direction * $radius);
        }

        return $path.'V'.$n($zero).'Z';
    }

    private function drawValues(Markup $svg, CartesianLayout $layout): void
    {
        $texts = [];
        foreach ($this->chart->series as $index => $series) {
            foreach ($series->values as $category => $value) {
                if (null !== $value) {
                    $y = $layout->values->position($value);
                    $texts[] = new Text(
                        $this->chart->format->format($value),
                        $this->group($layout, $category)->center($index),
                        $value < 0 ? $y + $this->fontSize : $y - self::VALUE_GAP,
                        'middle',
                    );
                }
            }
        }
        $this->drawTexts($svg, $texts, $this->palette->text());
    }

    private function drawLegend(Markup $svg, Legend $legend): void
    {
        $texts = [];
        foreach ($legend->items as $index => $item) {
            $svg->empty('rect', [
                'x' => $item->swatchX,
                'y' => $item->swatchY,
                'width' => Legend::SWATCH,
                'height' => Legend::SWATCH,
                'rx' => min(2.0, $this->theme->barRadius),
                'fill' => $this->palette->series($index),
            ]);
            $texts[] = $item->text;
        }
        $this->drawTexts($svg, $texts, $this->palette->text());
    }

    /**
     * @param list<Text> $texts
     */
    private function drawTexts(Markup $svg, array $texts, string $color): void
    {
        if ([] === $texts) {
            return;
        }

        $svg->start('g', ['fill' => $color]);
        foreach ($texts as $text) {
            $svg->start('text', [
                'x' => $text->x,
                'y' => $text->y,
                'text-anchor' => 'start' === $text->anchor ? null : $text->anchor,
            ]);
            if (null !== $text->full) {
                $svg->element('title', $text->full);
            }
            $svg->text($text->content)->end();
        }
        $svg->end();
    }
}
