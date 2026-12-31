<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Outline of a bar, with rounded corners on the value side only.
 *
 * @internal
 */
final readonly class Bar implements ShapeInterface
{
    private function __construct(
        private string $path,
        private float $left,
        private float $top,
        private float $right,
        private float $bottom,
    ) {
    }

    /**
     * @param float $base position of the start of the bar
     * @param float $end  position of the value, above or below the base
     */
    public static function vertical(float $x, float $width, float $base, float $end, float $radius): self
    {
        $radius = min($radius, $width / 2, abs($end - $base));
        $inner = $end + ($end < $base ? $radius : -$radius);
        $n = Markup::number(...);

        $path = $radius <= 0
            ? 'M'.$n($x).' '.$n($base).'V'.$n($end).'H'.$n($x + $width).'V'.$n($base).'Z'
            : 'M'.$n($x).' '.$n($base).'V'.$n($inner)
                .'Q'.$n($x).' '.$n($end).' '.$n($x + $radius).' '.$n($end)
                .'H'.$n($x + $width - $radius)
                .'Q'.$n($x + $width).' '.$n($end).' '.$n($x + $width).' '.$n($inner)
                .'V'.$n($base).'Z';

        return new self($path, $x, min($base, $end), $x + $width, max($base, $end));
    }

    /**
     * @param float $base position of the start of the bar
     * @param float $end  position of the value, on the right or left of the base
     */
    public static function horizontal(float $y, float $height, float $base, float $end, float $radius): self
    {
        $radius = min($radius, $height / 2, abs($end - $base));
        $inner = $end + ($end < $base ? $radius : -$radius);
        $n = Markup::number(...);

        $path = $radius <= 0
            ? 'M'.$n($base).' '.$n($y).'H'.$n($end).'V'.$n($y + $height).'H'.$n($base).'Z'
            : 'M'.$n($base).' '.$n($y).'H'.$n($inner)
                .'Q'.$n($end).' '.$n($y).' '.$n($end).' '.$n($y + $radius)
                .'V'.$n($y + $height - $radius)
                .'Q'.$n($end).' '.$n($y + $height).' '.$n($inner).' '.$n($y + $height)
                .'H'.$n($base).'Z';

        return new self($path, min($base, $end), $y, max($base, $end), $y + $height);
    }

    public function path(): string
    {
        return $this->path;
    }

    public function bounds(): array
    {
        return [$this->left, $this->top, $this->right, $this->bottom];
    }

    public function clip(float $x, float $y, float $dx, float $dy): array
    {
        $from = -\INF;
        $to = \INF;
        foreach ([[$x, $dx, $this->left, $this->right], [$y, $dy, $this->top, $this->bottom]] as [$start, $step, $min, $max]) {
            if (abs($step) < 1e-9) {
                if ($start < $min || $start > $max) {
                    return [];
                }
                continue;
            }
            $from = max($from, min(($min - $start) / $step, ($max - $start) / $step));
            $to = min($to, max(($min - $start) / $step, ($max - $start) / $step));
        }

        return $from < $to ? [[$from, $to]] : [];
    }
}
