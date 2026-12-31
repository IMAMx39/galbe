<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Layout\CartesianLayout;
use Imamx95\Galbe\Layout\Legend;
use Imamx95\Galbe\Layout\Text;
use Imamx95\Galbe\Theme\ThemeDefinition;

/**
 * Drawing context of a chart, with the parts common to several types.
 *
 * @internal
 */
final readonly class Canvas
{
    /** Opacity of a mark that gives way to the highlighted one. */
    private const FADED = 0.35;

    /** A gray mark stays readable on the background. */
    private const GRAYED = 0.7;

    public float $fontSize;

    public function __construct(
        public ThemeDefinition $theme,
        public Palette $palette,
        public Size $size,
        public Messages $messages,
        public bool $print = false,
        private bool $screen = true,
        public Markup $svg = new Markup(),
    ) {
        $this->fontSize = $size->fontSize();
    }

    /**
     * @param list<Text> $texts
     * @param float|null $fontSize null keeps the size of the chart
     */
    public function texts(array $texts, string $color, ?float $fontSize = null): void
    {
        if ([] === $texts) {
            return;
        }

        $this->svg->start('g', ['fill' => $color, 'font-size' => $fontSize, 'font-weight' => null === $fontSize ? null : 'bold']);
        foreach ($texts as $text) {
            $this->svg->start('text', [
                'x' => $text->x,
                'y' => $text->y,
                'text-anchor' => 'start' === $text->anchor ? null : $text->anchor,
                'font-weight' => $text->bold ? 'bold' : null,
            ]);
            if (null !== $text->full) {
                $this->svg->element('title', $text->full);
            }
            $this->svg->text($text->content)->end();
        }
        $this->svg->end();
    }

    /**
     * Attributes of a mark that gives way to the highlighted one.
     *
     * It keeps its color, unless the theme grays the others and the color carries no information.
     *
     * @param 'fill'|'stroke' $paint
     *
     * @return array<string, string|float>
     */
    public function faded(bool $colorIsUseful, string $paint = 'fill'): array
    {
        return !$colorIsUseful && $this->theme->mutesOthers
            ? [$paint => $this->palette->mutedText(), 'opacity' => self::GRAYED]
            : ['opacity' => self::FADED];
    }

    /**
     * Plot of the chart, for the optional script: it draws its cursor in this element.
     *
     * @param 'columns'|'line'|'rows'|'donut' $kind
     */
    public function plot(string $kind, float $left, float $top, float $right, float $bottom): void
    {
        if ($this->screen) {
            $this->svg->start('g', [
                'data-galbe' => implode(' ', [$kind, ...array_map(Markup::number(...), [$left, $top, $right, $bottom])]),
                'fill' => $this->palette->baseline(),
                'stroke' => 'donut' === $kind ? $this->palette->background() : null,
                'stroke-width' => 'donut' === $kind ? 2 : null,
            ])->end();
        }
    }

    /**
     * Links a part of a donut to the rows of the data table.
     *
     * @param non-empty-list<int> $rows
     *
     * @return array<string, string>
     */
    public function rows(array $rows, string $name): array
    {
        return $this->screen
            ? ['data-galbe-rows' => implode(' ', $rows)] + (\count($rows) > 1 ? ['data-galbe-name' => $name] : [])
            : [];
    }

    /**
     * Light track behind a bar, which shows the whole scale.
     */
    public function track(ShapeInterface $shape): void
    {
        $this->svg->empty('path', ['d' => $shape->path(), 'fill' => $this->palette->grid()]);
    }

    /**
     * Draws a mark of a series, inside a group that has the color of the series.
     *
     * @param array<string, string|float> $attributes see faded()
     */
    public function shape(ShapeInterface $shape, int $series, array $attributes = [], float $spacing = Hatch::SPACING): void
    {
        if (!$this->print) {
            $this->svg->empty('path', ['d' => $shape->path()] + $attributes);

            return;
        }

        $black = $this->palette->series($series);
        $this->svg->empty('path', [
            'd' => $shape->path(),
            'fill' => Hatch::isSolid($series) ? $black : $this->palette->background(),
            'stroke' => $black,
            'stroke-width' => 1,
        ] + $attributes);
        $lines = Hatch::lines($series, $shape, $spacing);
        if ('' !== $lines) {
            $this->svg->empty('path', ['d' => $lines, 'fill' => 'none', 'stroke' => $black, 'stroke-width' => 1] + $attributes);
        }
    }

    /**
     * Point of a line in black and white: its shape identifies the series.
     */
    public function marker(float $x, float $y, int $series, float $radius): void
    {
        $n = Markup::number(...);
        $path = match ($series % 6) {
            1, 4 => 'M'.$n($x - $radius).' '.$n($y - $radius).'H'.$n($x + $radius).'V'.$n($y + $radius).'H'.$n($x - $radius).'Z',
            2 => 'M'.$n($x).' '.$n($y - $radius * 1.2).'L'.$n($x + $radius * 1.2).' '.$n($y + $radius).'H'.$n($x - $radius * 1.2).'Z',
            3 => 'M'.$n($x).' '.$n($y - $radius * 1.4).'L'.$n($x + $radius * 1.4).' '.$n($y).'L'.$n($x).' '.$n($y + $radius * 1.4).'L'.$n($x - $radius * 1.4).' '.$n($y).'Z',
            default => null,
        };
        $attributes = [
            'fill' => \in_array($series % 6, [1, 3, 5], true) ? $this->palette->background() : $this->palette->series($series),
            'stroke' => $this->palette->series($series),
            'stroke-width' => 1.5,
        ];
        null === $path
            ? $this->svg->empty('circle', ['cx' => $x, 'cy' => $y, 'r' => $radius] + $attributes)
            : $this->svg->empty('path', ['d' => $path] + $attributes);
    }

    /**
     * @param list<string> $colors one per item
     * @param int|null     $dashed index of the item drawn as a dashed line
     * @param bool         $lines  whether the series are lines
     */
    public function legend(Legend $legend, array $colors, ?int $dashed = null, bool $lines = false): void
    {
        $texts = [];
        foreach ($legend->items as $index => $item) {
            $this->swatch($item->swatchX, $item->swatchY, $colors[$index], $index, $index === $dashed, $lines);
            $texts[] = $item->text;
        }
        $this->texts($texts, $this->palette->text());
    }

    public function swatch(float $x, float $y, string $color, int $series, bool $dashed = false, bool $line = false): void
    {
        if ($dashed) {
            $middle = $y + Legend::SWATCH / 2;
            $this->svg->empty('line', [
                'x1' => $x,
                'y1' => $middle,
                'x2' => $x + Legend::SWATCH,
                'y2' => $middle,
                'stroke' => $color,
                'stroke-width' => $this->theme->lineWidth,
                'stroke-dasharray' => '2 2',
            ]);

            return;
        }
        if ($this->print) {
            $line
                ? $this->marker($x + Legend::SWATCH / 2, $y + Legend::SWATCH / 2, $series, 3.5)
                : $this->shape(Bar::vertical($x, Legend::SWATCH, $y + Legend::SWATCH, $y, 0.0), $series, spacing: 3.5);

            return;
        }

        $this->svg->empty('rect', [
            'x' => $x,
            'y' => $y,
            'width' => Legend::SWATCH,
            'height' => Legend::SWATCH,
            'rx' => min(2.0, $this->theme->barRadius),
            'fill' => $color,
        ]);
    }

    /**
     * Horizontal lines of the ticks, except the base line.
     */
    public function grid(CartesianLayout $layout, float $baseline): void
    {
        if (!$this->theme->showGrid) {
            return;
        }

        $this->svg->start('g', ['stroke' => $this->palette->grid(), 'stroke-width' => 1]);
        foreach ($layout->values->domain->ticks as $tick) {
            if ($tick !== $baseline) {
                $this->horizontalLine($layout, $tick);
            }
        }
        $this->svg->end();
    }

    public function baseline(CartesianLayout $layout, float $value): void
    {
        $this->svg->start('g', ['stroke' => $this->palette->baseline(), 'stroke-width' => 1]);
        $this->horizontalLine($layout, $value);
        $this->svg->end();
    }

    private function horizontalLine(CartesianLayout $layout, float $value): void
    {
        $y = $layout->values->position($value);
        $this->svg->empty('line', ['x1' => $layout->left, 'y1' => $y, 'x2' => $layout->right, 'y2' => $y]);
    }
}
