<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Layout\CartesianLayout;
use Imamx95\Galbe\Layout\Text;
use Imamx95\Galbe\Layout\TextMeasurer;
use Imamx95\Galbe\Model\ProgressChart;

/**
 * Draws a bar filled up to the share of the target, under the percentage, the
 * value and the target.
 *
 * @internal
 */
final readonly class ProgressDrawing implements DrawingInterface
{
    private const PERCENTAGE_SCALE = 1.7;
    private const BAR_SCALE = 0.8;
    private const GAP = 12.0;

    private string $percentage;
    private string $detail;
    private float $percentageSize;
    private float $innerWidth;
    private bool $sameLine;

    public function __construct(private ProgressChart $chart, private Canvas $canvas)
    {
        $this->percentage = Share::format($chart->share());
        $this->detail = self::detail($chart);
        $this->percentageSize = $canvas->fontSize * self::PERCENTAGE_SCALE;
        $this->innerWidth = $canvas->size->width() - 2 * CartesianLayout::PADDING;
        $this->sameLine = TextMeasurer::width($this->percentage, $this->percentageSize) + self::GAP
            + TextMeasurer::width($this->detail, $canvas->fontSize) <= $this->innerWidth;
    }

    /**
     * Value and target, for example "695 / 750".
     */
    public static function detail(ProgressChart $chart): string
    {
        $format = $chart->options()->format;

        return $format->format($chart->value).' / '.$format->format($chart->target);
    }

    public function frame(): Frame
    {
        return new Frame($this->canvas->size->width(), $this->barTop() + $this->barHeight() + CartesianLayout::PADDING);
    }

    public function draw(): void
    {
        $left = CartesianLayout::PADDING;
        $baseline = $left + $this->percentageSize * 0.8;
        $palette = $this->canvas->palette;

        $this->canvas->texts([$this->text($this->percentage, $left, $baseline, $this->percentageSize)], $palette->text(), $this->percentageSize);
        $this->canvas->texts([
            $this->sameLine
                ? new Text($this->detail, $left + $this->innerWidth, $baseline, 'end')
                : $this->text($this->detail, $left, $baseline + $this->canvas->fontSize * 1.5, $this->canvas->fontSize),
        ], $palette->mutedText());

        $this->bar($this->innerWidth, $palette->grid());
        $share = min(1.0, $this->chart->share());
        if ($share > 0) {
            $this->bar($this->innerWidth * $share, $palette->series(0));
        }
    }

    private function text(string $content, float $x, float $y, float $fontSize): Text
    {
        $displayed = TextMeasurer::truncate($content, $this->innerWidth, $fontSize);

        return new Text($displayed, $x, $y, full: $displayed === $content ? null : $content);
    }

    private function bar(float $width, string $color): void
    {
        $height = $this->barHeight();
        $this->canvas->svg->empty('rect', [
            'x' => CartesianLayout::PADDING,
            'y' => $this->barTop(),
            'width' => $width,
            'height' => $height,
            'rx' => min($this->canvas->theme->barRadius, $height / 2, $width / 2),
            'fill' => $color,
        ]);
    }

    private function barTop(): float
    {
        return CartesianLayout::PADDING + $this->percentageSize + ($this->sameLine ? 0.0 : $this->canvas->fontSize * 1.5) + self::GAP / 2;
    }

    private function barHeight(): float
    {
        return $this->canvas->fontSize * self::BAR_SCALE;
    }
}
