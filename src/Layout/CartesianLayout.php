<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Layout;

use Imamx95\Galbe\Scale\CategoryScale;
use Imamx95\Galbe\Scale\LinearDomain;
use Imamx95\Galbe\Scale\LinearScale;

/**
 * Margins, axes and legend of a chart with categories below and values on the left.
 *
 * @internal
 */
final readonly class CartesianLayout
{
    public const PADDING = 12.0;
    private const GAP = 8.0;

    /** A label is never truncated below this width, in number of characters: some are skipped instead. */
    private const MIN_LABEL_WIDTH = 5.5;

    /**
     * @param list<Text> $ticks  one per tick of the value domain, in the same order
     * @param list<Text> $labels displayed category labels only
     */
    private function __construct(
        public float $left,
        public float $top,
        public float $right,
        public float $bottom,
        public LinearScale $values,
        public CategoryScale $categories,
        public array $ticks,
        public array $labels,
        public Legend $legend,
    ) {
    }

    /**
     * @param list<string> $tickTexts  one per tick of the domain
     * @param list<string> $labels     at least one
     * @param list<string> $legend     names of the series, empty to hide the legend
     * @param float        $gap        share of each category left empty
     * @param float        $spaceAbove height kept free above the highest tick
     * @param float        $spaceBelow height kept free below the lowest tick
     * @param float        $spaceRight width kept free on the right
     */
    public static function create(
        LinearDomain $domain,
        array $tickTexts,
        array $labels,
        array $legend,
        float $width,
        float $height,
        float $fontSize,
        float $gap = 0.0,
        float $spaceAbove = 0.0,
        float $spaceBelow = 0.0,
        float $spaceRight = 0.0,
    ): self {
        $legendBox = Legend::create($legend, self::PADDING, self::PADDING, $width - self::PADDING, $fontSize);
        $legendHeight = $legendBox->height > 0 ? $legendBox->height + self::GAP : 0.0;

        // Half a line keeps the highest tick text inside the chart.
        $top = self::PADDING + $legendHeight + max($fontSize / 2, $spaceAbove);
        $labelBaseline = $height - self::PADDING;
        $bottom = $labelBaseline - $fontSize - self::GAP - $spaceBelow;

        $tickWidth = 0.0;
        foreach ($tickTexts as $text) {
            $tickWidth = max($tickWidth, TextMeasurer::width($text, $fontSize));
        }
        $left = self::PADDING + $tickWidth + self::GAP;
        $right = $width - self::PADDING - $spaceRight;

        $minLabelWidth = self::MIN_LABEL_WIDTH * $fontSize;
        $slot = ($right - $left) / \count($labels);
        if ($slot < $minLabelWidth) {
            // Labels are wider than their slot: the first and last ones must not leave the chart.
            $half = self::widest($labels, $minLabelWidth, $fontSize) / 2;
            $left = max($left, $half);
            $right = min($right, $width - $half);
            $slot = ($right - $left) / \count($labels);
        }

        $categories = new CategoryScale(\count($labels), $left, $right, $gap);
        $values = new LinearScale($domain, $bottom, $top);

        $ticks = [];
        foreach ($tickTexts as $index => $text) {
            $y = $values->position($domain->ticks[$index]);
            $ticks[] = new Text($text, $left - self::GAP, Text::centeredBaseline($y, $fontSize), 'end');
        }

        return new self($left, $top, $right, $bottom, $values, $categories, $ticks, self::labels($labels, $categories, $slot, $minLabelWidth, $labelBaseline, $fontSize), $legendBox);
    }

    /**
     * Truncates labels that are too long, then keeps one out of N when they still do not fit.
     *
     * @param list<string> $labels
     *
     * @return list<Text>
     */
    private static function labels(array $labels, CategoryScale $categories, float $slot, float $minWidth, float $baseline, float $fontSize): array
    {
        $maxWidth = max($slot - self::GAP, $minWidth);
        $every = (int) max(1, ceil((self::widest($labels, $maxWidth, $fontSize) + self::GAP) / $slot - 1e-9));

        $texts = [];
        foreach ($labels as $index => $label) {
            if (0 === $index % $every) {
                $content = TextMeasurer::truncate($label, $maxWidth, $fontSize);
                $texts[] = new Text($content, $categories->center($index), $baseline, 'middle', $content === $label ? null : $label);
            }
        }

        return $texts;
    }

    /**
     * @param list<string> $labels
     */
    private static function widest(array $labels, float $maxWidth, float $fontSize): float
    {
        $widest = 0.0;
        foreach ($labels as $label) {
            $widest = max($widest, TextMeasurer::width($label, $fontSize));
        }

        return min($widest, $maxWidth);
    }
}
