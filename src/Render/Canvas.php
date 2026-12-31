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
    public float $fontSize;

    public function __construct(
        public ThemeDefinition $theme,
        public Palette $palette,
        public Size $size,
        public Messages $messages,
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
            ]);
            if (null !== $text->full) {
                $this->svg->element('title', $text->full);
            }
            $this->svg->text($text->content)->end();
        }
        $this->svg->end();
    }

    /**
     * @param list<string> $colors one per item
     * @param int|null     $dashed index of the item drawn as a dashed line
     */
    public function legend(Legend $legend, array $colors, ?int $dashed = null): void
    {
        $texts = [];
        foreach ($legend->items as $index => $item) {
            $this->swatch($item->swatchX, $item->swatchY, $colors[$index], $index === $dashed);
            $texts[] = $item->text;
        }
        $this->texts($texts, $this->palette->text());
    }

    public function swatch(float $x, float $y, string $color, bool $dashed = false): void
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
