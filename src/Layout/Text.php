<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Layout;

/**
 * Text placed on the chart. `$y` is the baseline.
 *
 * @internal
 */
final readonly class Text
{
    /**
     * @param 'start'|'middle'|'end' $anchor
     * @param string|null            $full   complete text, when the displayed one is truncated
     */
    public function __construct(
        public string $content,
        public float $x,
        public float $y,
        public string $anchor = 'start',
        public ?string $full = null,
        public bool $bold = false,
    ) {
    }

    /**
     * Baseline that centers a line of text on `$y`. SVG has an attribute for
     * this, but PDF engines ignore it.
     */
    public static function centeredBaseline(float $y, float $fontSize): float
    {
        return $y + $fontSize * 0.35;
    }
}
