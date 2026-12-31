<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Layout;

/**
 * Names of the series on one or more lines, in the order of the series.
 *
 * @internal
 */
final readonly class Legend
{
    public const SWATCH = 10.0;
    private const SWATCH_GAP = 6.0;
    private const ITEM_GAP = 16.0;

    /**
     * @param list<LegendItem> $items
     */
    private function __construct(
        public array $items,
        public float $height,
    ) {
    }

    /**
     * @param list<string> $names
     */
    public static function create(array $names, float $left, float $top, float $right, float $fontSize): self
    {
        if ([] === $names) {
            return new self([], 0.0);
        }

        $items = [];
        $lineHeight = $fontSize * 1.5;
        $textOffset = self::SWATCH + self::SWATCH_GAP;
        $x = $left;
        $line = 0;

        foreach ($names as $name) {
            $content = TextMeasurer::truncate($name, $right - $left - $textOffset, $fontSize);
            $width = $textOffset + TextMeasurer::width($content, $fontSize);
            if ($x > $left && $x + $width > $right) {
                $x = $left;
                ++$line;
            }
            $middle = $top + $lineHeight * ($line + 0.5);
            $items[] = new LegendItem(
                new Text($content, $x + $textOffset, Text::centeredBaseline($middle, $fontSize), full: $content === $name ? null : $name),
                $x,
                $middle - self::SWATCH / 2,
            );
            $x += $width + self::ITEM_GAP;
        }

        return new self($items, $lineHeight * ($line + 1));
    }
}
