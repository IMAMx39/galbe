<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Theme;

/**
 * Colors and shapes of a theme. Use named arguments: options may be added.
 *
 * Colors are written as #rrggbb, the only notation every PDF engine reads.
 */
final readonly class ThemeDefinition
{
    /**
     * @param string       $background     background of the chart
     * @param string       $text           values and labels
     * @param string       $mutedText      axis texts
     * @param string       $grid           grid lines
     * @param string       $baseline       zero line
     * @param list<string> $series         colors of the series, in a fixed order; 6 cover every chart
     * @param string|null  $fontFamily     null inherits the font of the page
     * @param bool         $showGrid       false only keeps the zero line
     * @param float        $barRadius      radius of the bar corners, in pixels
     * @param bool         $barTrack       draws a light track behind the bars
     * @param float        $lineWidth      width of the lines, in pixels
     * @param bool         $smoothLines    smooths the lines by default
     * @param bool         $lineArea       fills the area under the lines by default
     * @param float        $donutThickness share of the donut radius that is filled, from 0 excluded to 1
     * @param bool         $mutesOthers    grays the other values when one is highlighted
     * @param self|null    $dark           dark version, of which only the colors are used; null keeps the same colors
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public string $background,
        public string $text,
        public string $mutedText,
        public string $grid,
        public string $baseline,
        public array $series,
        public ?string $fontFamily = null,
        public bool $showGrid = true,
        public float $barRadius = 0.0,
        public bool $barTrack = false,
        public float $lineWidth = 2.0,
        public bool $smoothLines = false,
        public bool $lineArea = false,
        public float $donutThickness = 0.35,
        public bool $mutesOthers = false,
        public ?self $dark = null,
    ) {
        if ([] === $series) {
            throw new \InvalidArgumentException('A theme needs at least one series color.');
        }
        foreach ([$background, $text, $mutedText, $grid, $baseline, ...$series] as $color) {
            if (1 !== preg_match('/^#[0-9a-f]{6}$/iD', $color)) {
                throw new \InvalidArgumentException(\sprintf('A theme color must be written as #rrggbb, "%s" given.', $color));
            }
        }
        if (!($barRadius >= 0.0 && is_finite($barRadius))) {
            throw new \InvalidArgumentException('The bar radius of a theme cannot be negative.');
        }
        if (!($lineWidth > 0.0 && is_finite($lineWidth))) {
            throw new \InvalidArgumentException('The line width of a theme must be positive.');
        }
        if (!($donutThickness > 0.0 && $donutThickness <= 1.0)) {
            throw new \InvalidArgumentException('The donut thickness of a theme must be between 0 excluded and 1.');
        }
    }

    /**
     * Shapes of this theme, with the colors of its dark version.
     *
     * @internal
     */
    public function darkVersion(): self
    {
        $colors = $this->dark ?? $this;

        return new self(
            background: $colors->background,
            text: $colors->text,
            mutedText: $colors->mutedText,
            grid: $colors->grid,
            baseline: $colors->baseline,
            series: $colors->series,
            fontFamily: $this->fontFamily,
            showGrid: $this->showGrid,
            barRadius: $this->barRadius,
            barTrack: $this->barTrack,
            lineWidth: $this->lineWidth,
            smoothLines: $this->smoothLines,
            lineArea: $this->lineArea,
            donutThickness: $this->donutThickness,
            mutesOthers: $this->mutesOthers,
        );
    }

    /**
     * Color of a series. Colors are reused when the theme has fewer of them.
     *
     * @internal
     */
    public function seriesColor(int $index): string
    {
        return $this->series[$index % \count($this->series)];
    }
}
