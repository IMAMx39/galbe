<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Model\SparklineChart;

/**
 * Draws a line that uses the whole height, with its last known value marked.
 *
 * @internal
 */
final readonly class SparklineDrawing implements DrawingInterface
{
    /** Room for the point and for the thickness of the line. */
    private const PADDING = 4.0;
    private const MAX_POINT_RADIUS = 3.5;

    public function __construct(private SparklineChart $chart, private Canvas $canvas)
    {
    }

    public function frame(): Frame
    {
        return Frame::sparkline($this->canvas->size);
    }

    public function draw(): void
    {
        $points = $this->points();
        $color = $this->canvas->palette->series(0);
        $lineWidth = min(self::PADDING, $this->canvas->theme->lineWidth);
        $svg = $this->canvas->svg;

        foreach (Curve::segments($points) as $segment) {
            if (1 === \count($segment)) {
                [$x, $y] = $segment[0];
                $svg->empty('circle', ['cx' => $x, 'cy' => $y, 'r' => $lineWidth / 2, 'fill' => $color]);
            } else {
                $svg->empty('path', [
                    'd' => Curve::path($segment, $this->canvas->theme->smoothLines),
                    'fill' => 'none',
                    'stroke' => $color,
                    'stroke-width' => $lineWidth,
                    'stroke-linejoin' => 'round',
                ]);
            }
        }

        $last = $points[$this->chart->lastKnownIndex() ?? 0] ?? null;
        if (null !== $last) {
            $svg->empty('circle', ['cx' => $last[0], 'cy' => $last[1], 'r' => min(self::MAX_POINT_RADIUS, $lineWidth * 1.5), 'fill' => $color]);
        }
    }

    /**
     * @return list<array{float, float}|null>
     */
    private function points(): array
    {
        $values = $this->chart->values();
        $known = array_filter($values, static fn (int|float|null $value): bool => null !== $value);
        if ([] === $known) {
            return [];
        }

        $frame = $this->frame();
        $width = $frame->width - 2 * self::PADDING;
        $height = $frame->height - 2 * self::PADDING;
        $last = \count($values) - 1;

        // Halved so that the range of extreme values stays finite.
        $min = min($known) / 2;
        $range = max($known) / 2 - $min;

        $points = [];
        foreach ($values as $index => $value) {
            $points[] = null === $value ? null : [
                self::PADDING + $width * (0 === $last ? 0.5 : $index / $last),
                self::PADDING + $height * (1 - ($range > 0 ? ($value / 2 - $min) / $range : 0.5)),
            ];
        }

        return $points;
    }
}
