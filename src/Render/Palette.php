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
     * @param bool $variables false writes the theme values only, for files and PDF
     */
    public function __construct(
        private ThemeDefinition $theme,
        private bool $variables,
    ) {
    }

    public function background(): string
    {
        return $this->value('background', $this->theme->background);
    }

    public function text(): string
    {
        return $this->value('text', $this->theme->text);
    }

    public function mutedText(): string
    {
        return $this->value('muted-text', $this->theme->mutedText);
    }

    public function grid(): string
    {
        return $this->value('grid', $this->theme->grid);
    }

    public function baseline(): string
    {
        return $this->value('baseline', $this->theme->baseline);
    }

    public function series(int $index): string
    {
        return $this->value('series-'.($index + 1), $this->theme->seriesColor($index));
    }

    /**
     * @return string|null null when the font is the one of the page and cannot be overridden
     */
    public function font(): ?string
    {
        return $this->variables ? $this->value('font', $this->theme->fontFamily ?? 'inherit') : $this->theme->fontFamily;
    }

    private function value(string $name, string $value): string
    {
        return $this->variables ? \sprintf('var(--galbe-%s, %s)', $name, $value) : $value;
    }
}
