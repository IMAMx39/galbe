<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Part of a ring between two angles, or the whole ring.
 *
 * @internal
 */
final readonly class RingSector implements ShapeInterface
{
    private const FULL_TURN = 2 * \M_PI;

    /**
     * @param float $start angle in radians, clockwise from the right
     * @param float $sweep greater than 0, up to a full turn
     */
    public function __construct(
        private float $x,
        private float $y,
        private float $innerRadius,
        private float $outerRadius,
        private float $start,
        private float $sweep,
    ) {
    }

    public function path(): string
    {
        if ($this->isFull()) {
            // Opposite directions leave the hole empty.
            return $this->circle($this->outerRadius, 1).$this->circle($this->innerRadius, 0);
        }

        $end = $this->start + $this->sweep;
        $large = $this->sweep > \M_PI ? 1 : 0;

        return 'M'.$this->point($this->outerRadius, $this->start)
            .$this->arc($this->outerRadius, $large, 1).$this->point($this->outerRadius, $end)
            .'L'.$this->point($this->innerRadius, $end)
            .$this->arc($this->innerRadius, $large, 0).$this->point($this->innerRadius, $this->start)
            .'Z';
    }

    public function bounds(): array
    {
        return [$this->x - $this->outerRadius, $this->y - $this->outerRadius, $this->x + $this->outerRadius, $this->y + $this->outerRadius];
    }

    public function clip(float $x, float $y, float $dx, float $dy): array
    {
        $x -= $this->x;
        $y -= $this->y;

        // Every crossing with an edge, then the parts between two of them that are inside.
        $crossings = [];
        $projection = $x * $dx + $y * $dy;
        foreach ([$this->innerRadius, $this->outerRadius] as $radius) {
            $delta = $projection ** 2 - ($x ** 2 + $y ** 2 - $radius ** 2);
            if ($delta > 0) {
                $crossings[] = -$projection - sqrt($delta);
                $crossings[] = -$projection + sqrt($delta);
            }
        }
        foreach ($this->isFull() ? [] : [$this->start, $this->start + $this->sweep] as $angle) {
            $across = $dx * sin($angle) - $dy * cos($angle);
            if (abs($across) > 1e-9) {
                $crossings[] = ($y * cos($angle) - $x * sin($angle)) / $across;
            }
        }
        sort($crossings);

        $segments = [];
        for ($i = 1, $count = \count($crossings); $i < $count; ++$i) {
            $middle = ($crossings[$i - 1] + $crossings[$i]) / 2;
            if ($crossings[$i] > $crossings[$i - 1] && $this->contains($x + $middle * $dx, $y + $middle * $dy)) {
                $segments[] = [$crossings[$i - 1], $crossings[$i]];
            }
        }

        return $segments;
    }

    private function contains(float $x, float $y): bool
    {
        $radius = hypot($x, $y);
        if ($radius < $this->innerRadius || $radius > $this->outerRadius) {
            return false;
        }
        $angle = fmod(atan2($y, $x) - $this->start, self::FULL_TURN);

        return $this->isFull() || ($angle < 0 ? $angle + self::FULL_TURN : $angle) <= $this->sweep;
    }

    private function isFull(): bool
    {
        return $this->sweep >= self::FULL_TURN - 1e-6;
    }

    private function circle(float $radius, int $direction): string
    {
        return 'M'.$this->point($radius, 0.0)
            .$this->arc($radius, 1, $direction).$this->point($radius, \M_PI)
            .$this->arc($radius, 1, $direction).$this->point($radius, 0.0)
            .'Z';
    }

    private function arc(float $radius, int $large, int $direction): string
    {
        return \sprintf('A%s %s 0 %d %d ', Markup::number($radius), Markup::number($radius), $large, $direction);
    }

    private function point(float $radius, float $angle): string
    {
        return Markup::number($this->x + $radius * cos($angle)).' '.Markup::number($this->y + $radius * sin($angle));
    }
}
