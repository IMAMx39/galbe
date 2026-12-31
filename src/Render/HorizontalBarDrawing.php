<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Layout\CartesianLayout;
use Imamx95\Galbe\Layout\Text;
use Imamx95\Galbe\Layout\TextMeasurer;
use Imamx95\Galbe\Model\Dataset;
use Imamx95\Galbe\Model\HorizontalBarChart;
use Imamx95\Galbe\Scale\CategoryScale;

/**
 * Draws horizontal bars: the label on the left, the value at the end of the bar.
 *
 * There is no axis, since every value is written.
 *
 * @internal
 */
final readonly class HorizontalBarDrawing implements DrawingInterface
{
    private const GAP = 8.0;
    private const VALUE_GAP = 5.0;
    private const ROW_GAP = 0.3;
    private const MAX_BAR_HEIGHT = 32.0;

    /** Height of a row, in lines of text: below this, the chart grows instead of hiding labels. */
    private const MIN_ROW_HEIGHT = 1.8;
    private const MAX_LABEL_WIDTH = 0.35;

    private Dataset $data;

    /** @var list<string> */
    private array $labels;

    /** @var list<int|float|null> */
    private array $values;

    /** @var list<string|null> */
    private array $texts;

    public function __construct(HorizontalBarChart $chart, private Canvas $canvas)
    {
        $format = $chart->options()->format;
        $this->data = $chart->data();
        $this->labels = $chart->data()->formattedLabels();
        $this->values = $chart->data()->values();
        $this->texts = array_map(static fn (int|float|null $value): ?string => null === $value ? null : $format->format($value), $this->values);
    }

    public function frame(): Frame
    {
        $rows = \count($this->labels) * self::MIN_ROW_HEIGHT * $this->canvas->fontSize;

        return new Frame($this->canvas->size->width(), max($this->canvas->size->height(), $rows + 2 * CartesianLayout::PADDING));
    }

    public function draw(): void
    {
        $frame = $this->frame();
        $fontSize = $this->canvas->fontSize;
        $svg = $this->canvas->svg;

        $known = array_filter($this->values, static fn (int|float|null $value): bool => null !== $value);
        $min = (float) min(0, ...array_values($known));
        $max = (float) max(0, ...array_values($known));
        $range = $max - $min;
        if (!is_finite($range)) {
            throw new \RangeException('The range of the values is too large to be represented.');
        }

        $labelWidth = min($this->widest($this->labels), self::MAX_LABEL_WIDTH * $frame->width);
        $left = CartesianLayout::PADDING + $labelWidth + self::GAP + $this->valueSpace(true);
        $right = max($left + 1, $frame->width - CartesianLayout::PADDING - $this->valueSpace(false));
        $position = static fn (float $value): float => $left + ($range > 0 ? ($value - $min) / $range : 0.0) * ($right - $left);

        $rows = new CategoryScale(\count($this->labels), CartesianLayout::PADDING, $frame->height - CartesianLayout::PADDING, self::ROW_GAP);
        $height = min($rows->bandWidth, self::MAX_BAR_HEIGHT);
        $zero = $position(0.0);

        $faded = $this->canvas->faded(false);
        $labels = $texts = [];
        $this->canvas->plot('rows', 0.0, CartesianLayout::PADDING, $frame->width, $frame->height - CartesianLayout::PADDING);
        $svg->start('g', ['fill' => $this->canvas->palette->series(0)]);
        foreach ($this->values as $index => $value) {
            $center = $rows->center($index);
            $baseline = Text::centeredBaseline($center, $fontSize);
            $content = TextMeasurer::truncate($this->labels[$index], $labelWidth, $fontSize);
            $labels[] = new Text($content, CartesianLayout::PADDING, $baseline, full: $content === $this->labels[$index] ? null : $this->labels[$index]);

            if (null === $value || null === $this->texts[$index]) {
                continue;
            }
            $end = $position((float) $value);
            $bold = $index === $this->data->highlight;
            if ($this->canvas->theme->barTrack) {
                $this->canvas->track(Bar::horizontal($center - $height / 2, $height, $left, $right, $this->canvas->theme->barRadius));
            }
            if (0.0 !== (float) $value) {
                $this->canvas->shape(Bar::horizontal($center - $height / 2, $height, $zero, $end, $this->canvas->theme->barRadius), 0, $this->data->isFaded($index) ? $faded : []);
            }
            $texts[] = $value < 0
                ? new Text($this->texts[$index], $end - self::VALUE_GAP, $baseline, 'end', bold: $bold)
                : new Text($this->texts[$index], $end + self::VALUE_GAP, $baseline, bold: $bold);
        }
        $svg->end();

        $svg->empty('line', [
            'x1' => $zero,
            'y1' => CartesianLayout::PADDING,
            'x2' => $zero,
            'y2' => $frame->height - CartesianLayout::PADDING,
            'stroke' => $this->canvas->palette->baseline(),
            'stroke-width' => 1,
        ]);
        $this->canvas->texts($labels, $this->canvas->palette->mutedText());
        $this->canvas->texts($texts, $this->canvas->palette->text());
    }

    /**
     * Width kept free at one end of the bars for the values.
     */
    private function valueSpace(bool $negative): float
    {
        $texts = [];
        foreach ($this->values as $index => $value) {
            if (null !== $value && null !== $this->texts[$index] && $negative === $value < 0) {
                $texts[] = $this->texts[$index];
            }
        }

        return [] === $texts ? 0.0 : $this->widest($texts) + self::VALUE_GAP;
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
