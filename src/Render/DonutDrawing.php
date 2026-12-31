<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Layout\CartesianLayout;
use Imamx95\Galbe\Layout\Legend;
use Imamx95\Galbe\Layout\Text;
use Imamx95\Galbe\Layout\TextMeasurer;
use Imamx95\Galbe\Model\DonutChart;
use Imamx95\Galbe\Model\DonutPart;

/**
 * Draws a donut, with its total in the center and the shares in the legend.
 *
 * @internal
 */
final readonly class DonutDrawing implements DrawingInterface
{
    private const MAX_RING_WIDTH = 0.45;
    private const LEGEND_GAP = 24.0;
    private const COLUMN_GAP = 12.0;
    private const SWATCH_GAP = 6.0;
    private const PART_GAP = 1.5;
    private const TOTAL_SCALE = 1.7;

    public function __construct(private DonutChart $chart, private Canvas $canvas)
    {
    }

    public function frame(): Frame
    {
        return Frame::ofSize($this->canvas->size);
    }

    public function draw(): void
    {
        $parts = $this->chart->parts($this->canvas->messages->others);
        $width = $this->canvas->size->width();
        $height = $this->canvas->size->height();

        $radius = min($height - 2 * CartesianLayout::PADDING, $width * self::MAX_RING_WIDTH) / 2;
        $shares = array_map(static fn (DonutPart $part): string => Share::format($part->share), $parts);
        $shareWidth = $this->widest($shares);
        $fixed = Legend::SWATCH + self::SWATCH_GAP + self::COLUMN_GAP + $shareWidth;
        $available = $width - 2 * CartesianLayout::PADDING - 2 * $radius - self::LEGEND_GAP;
        $nameWidth = min($this->widest(array_map(static fn (DonutPart $part): string => $part->name, $parts)), $available - $fixed);

        // The ring and its legend are centered together.
        $left = ($width - 2 * $radius - self::LEGEND_GAP - $fixed - $nameWidth) / 2;
        $centerX = $left + $radius;
        $centerY = $height / 2;

        $this->drawRing($parts, $centerX, $centerY, $radius);
        $this->canvas->plot('donut', $centerX - $radius, $centerY - $radius, $centerX + $radius, $centerY + $radius);
        $totalFits = $this->drawTotal($centerX, $centerY, 2 * $radius * (1 - $this->canvas->theme->donutThickness));
        $this->drawLegend($parts, $shares, $left + 2 * $radius + self::LEGEND_GAP, $centerY, $nameWidth, $fixed, $totalFits);
    }

    /**
     * @param list<DonutPart> $parts
     */
    private function drawRing(array $parts, float $x, float $y, float $outerRadius): void
    {
        $svg = $this->canvas->svg;
        $thickness = $outerRadius * $this->canvas->theme->donutThickness;
        $radius = $outerRadius - $thickness / 2;
        $visible = \count(array_filter($parts, static fn (DonutPart $part): bool => $part->share > 0));
        $gap = $visible > 1 ? self::PART_GAP / $radius : 0.0;

        $svg->start('g', ['fill' => 'none', 'stroke-width' => $thickness]);
        $angle = -\M_PI_2;
        foreach ($parts as $index => $part) {
            $sweep = $part->share * 2 * \M_PI;
            if ($part->share <= 0) {
                continue;
            }
            // A stroked arc cannot make a full turn: a single part is a filled ring.
            if ($this->canvas->print || 1 === $visible) {
                $sector = new RingSector($x, $y, $outerRadius - $thickness, $outerRadius, $angle, 1 === $visible ? 2 * \M_PI : $sweep);
                $this->canvas->shape($sector, $index, ['fill' => $this->canvas->palette->series($index), 'stroke' => 'none'] + $this->canvas->rows($part->rows, $part->name) + ($part->faded ? $this->canvas->faded(true) : []));
                $angle += $sweep;
                continue;
            }
            $color = $this->canvas->palette->series($index);
            // A tiny part keeps its width: the gap would erase it.
            $margin = $sweep > 3 * $gap ? $gap / 2 : 0.0;
            $start = $angle + $margin;
            $end = $angle + $sweep - $margin;
            $svg->empty('path', ($part->faded ? $this->canvas->faded(true) : []) + [
                'd' => \sprintf(
                    'M%s %sA%s %s 0 %d 1 %s %s',
                    Markup::number($x + $radius * cos($start)),
                    Markup::number($y + $radius * sin($start)),
                    Markup::number($radius),
                    Markup::number($radius),
                    $end - $start > \M_PI ? 1 : 0,
                    Markup::number($x + $radius * cos($end)),
                    Markup::number($y + $radius * sin($end)),
                ),
                'stroke' => $color,
            ] + $this->canvas->rows($part->rows, $part->name));
            $angle += $sweep;
        }
        $svg->end();
    }

    /**
     * Writes the total in the hole, as large as it can be.
     *
     * @return bool false when it does not fit
     */
    private function drawTotal(float $x, float $y, float $holeWidth): bool
    {
        $fontSize = $this->canvas->fontSize;
        $total = $this->total();
        $available = $holeWidth * 0.85;
        $size = min($fontSize * self::TOTAL_SCALE, $available / TextMeasurer::width($total, 1.0));
        if ($size < $fontSize) {
            return false;
        }

        $label = $this->label();
        $content = TextMeasurer::truncate($label, $available * 0.9, $fontSize);
        $this->canvas->texts([new Text($total, $x, $y + $size * 0.15, 'middle')], $this->canvas->palette->text(), $size);
        $this->canvas->texts([new Text($content, $x, $y + $size * 0.15 + $fontSize * 1.35, 'middle', $content === $label ? null : $label)], $this->canvas->palette->mutedText());

        return true;
    }

    /**
     * @param list<DonutPart> $parts
     * @param list<string>    $shares
     */
    private function drawLegend(array $parts, array $shares, float $x, float $centerY, float $nameWidth, float $fixed, bool $totalFits): void
    {
        $fontSize = $this->canvas->fontSize;
        $lineHeight = $fontSize * 1.7;
        $lines = \count($parts) + ($totalFits ? 0 : 2);
        $top = $centerY - $lines * $lineHeight / 2;
        $right = $x + $nameWidth + $fixed;
        $highlighted = null !== $this->chart->data()->highlight;

        $texts = [];
        foreach ($parts as $index => $part) {
            $middle = $top + ($index + 0.5) * $lineHeight;
            $baseline = Text::centeredBaseline($middle, $fontSize);
            $bold = $highlighted && !$part->faded;
            $name = TextMeasurer::truncate($part->name, $nameWidth, $fontSize);
            $this->canvas->swatch($x, $middle - Legend::SWATCH / 2, $this->canvas->palette->series($index), $index);
            $texts[] = new Text($name, $x + Legend::SWATCH + self::SWATCH_GAP, $baseline, full: $name === $part->name ? null : $part->name, bold: $bold);
            $texts[] = new Text($shares[$index], $right, $baseline, 'end', bold: $bold);
        }
        $this->canvas->texts($texts, $this->canvas->palette->text());

        if (!$totalFits) {
            $line = \count($parts);
            $label = TextMeasurer::truncate($this->label(), $right - $x, $fontSize);
            $this->canvas->texts([new Text($label, $x, Text::centeredBaseline($top + ($line + 0.6) * $lineHeight, $fontSize))], $this->canvas->palette->mutedText());
            $this->canvas->texts([new Text($this->total(), $x, Text::centeredBaseline($top + ($line + 1.4) * $lineHeight, $fontSize))], $this->canvas->palette->text());
        }
    }

    private function total(): string
    {
        return $this->chart->options()->format->format($this->chart->total());
    }

    private function label(): string
    {
        return $this->chart->centerText() ?? $this->canvas->messages->total;
    }

    /**
     * @param list<string> $texts
     */
    private function widest(array $texts): float
    {
        $widest = 0.0;
        foreach ($texts as $text) {
            $widest = max($widest, TextMeasurer::width($text, $this->canvas->fontSize));
        }

        return $widest;
    }
}
