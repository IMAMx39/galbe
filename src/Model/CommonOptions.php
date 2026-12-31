<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

use Imamx95\Galbe\Theme\ThemeInterface;

/**
 * Methods shared by every type of chart. Each one returns a copy.
 *
 * @internal
 */
trait CommonOptions
{
    public readonly string $title;

    private readonly ChartOptions $options;

    public function title(): string
    {
        return $this->title;
    }

    /**
     * Sets the format of the values. By default, Format::number().
     */
    public function format(NumberFormat $format): self
    {
        $options = $this->options;

        return $this->withOptions(new ChartOptions($options->title, $format, $options->theme, $options->emptyMessage, $options->description));
    }

    /**
     * Sets the theme of this chart. By default, the one from the configuration.
     */
    public function theme(ThemeInterface $theme): self
    {
        $options = $this->options;

        return $this->withOptions(new ChartOptions($options->title, $options->format, $theme, $options->emptyMessage, $options->description));
    }

    /**
     * Sets the text displayed when there is no value. By default, a message translated by the bundle.
     */
    public function emptyMessage(string $text): self
    {
        $options = $this->options;

        return $this->withOptions(new ChartOptions($options->title, $options->format, $options->theme, $text, $options->description));
    }

    /**
     * Sets a text that completes the title for screen readers, for example the main trend.
     */
    public function description(string $text): self
    {
        $options = $this->options;

        return $this->withOptions(new ChartOptions($options->title, $options->format, $options->theme, $options->emptyMessage, $text));
    }

    /**
     * @internal
     */
    public function options(): ChartOptions
    {
        return $this->options;
    }

    abstract private function withOptions(ChartOptions $options): self;
}
