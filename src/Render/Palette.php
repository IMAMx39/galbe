<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Theme\ThemeDefinition;

/**
 * Colors and font written in the SVG.
 *
 * On screen, each one is a CSS variable whose fallback is the theme value, so a
 * page can override it. It is written in an attribute rather than in a style,
 * which a strict Content-Security-Policy would block.
 *
 * @internal
 */
final readonly class Palette
{
    /**
     * @param bool                 $variables false writes the theme values only, for files and PDF
     * @param ThemeDefinition|null $dark      colors used when the system prefers a dark display
     */
    public function __construct(
        private ThemeDefinition $theme,
        private bool $variables,
        private ?ThemeDefinition $dark = null,
    ) {
    }

    public function background(): string
    {
        return $this->value('background', $this->theme->background, $this->dark?->background);
    }

    public function text(): string
    {
        return $this->value('text', $this->theme->text, $this->dark?->text);
    }

    public function mutedText(): string
    {
        return $this->value('muted-text', $this->theme->mutedText, $this->dark?->mutedText);
    }

    public function grid(): string
    {
        return $this->value('grid', $this->theme->grid, $this->dark?->grid);
    }

    public function baseline(): string
    {
        return $this->value('baseline', $this->theme->baseline, $this->dark?->baseline);
    }

    public function series(int $index): string
    {
        return $this->value('series-'.($index + 1), $this->theme->seriesColor($index), $this->dark?->seriesColor($index));
    }

    /**
     * An image inherits no font: without one from the theme, it uses a common sans-serif.
     */
    public function font(): string
    {
        return $this->variables
            ? $this->value('font', $this->theme->fontFamily ?? 'inherit')
            : $this->theme->fontFamily ?? 'Helvetica, Arial, sans-serif';
    }

    private function value(string $name, string $light, ?string $dark = null): string
    {
        if (!$this->variables) {
            return $light;
        }

        // The stylesheet of the bundle sets "color-scheme", which light-dark() follows.
        return \sprintf('var(--galbe-%s, %s)', $name, null === $dark ? $light : \sprintf('light-dark(%s, %s)', $light, $dark));
    }
}
