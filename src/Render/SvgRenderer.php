<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Layout\CartesianLayout;
use Imamx95\Galbe\Layout\Text;
use Imamx95\Galbe\Layout\TextMeasurer;
use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Theme\ThemeInterface;

/**
 * Draws a chart of any type.
 *
 * @internal
 */
final readonly class SvgRenderer
{
    public function __construct(private ThemeInterface $defaultTheme)
    {
    }

    /**
     * @param bool $cssVariables lets the page override colors; false gives a standalone SVG
     *
     * @throws InvalidChartException
     */
    public function render(ChartInterface $chart, RenderOptions $options = new RenderOptions(), bool $cssVariables = true, Messages $messages = new Messages()): string
    {
        if (!$chart instanceof BarChart) {
            throw new \LogicException(\sprintf('Charts of type "%s" cannot be drawn.', $chart::class));
        }

        $chart->validate();

        $theme = ($chart->theme ?? $this->defaultTheme)->definition();
        $palette = new Palette($theme, $cssVariables);
        $width = $options->size->width();
        $height = $options->size->height();

        $svg = new Markup();
        $svg->start('svg', [
            'xmlns' => 'http://www.w3.org/2000/svg',
            'viewBox' => '0 0 '.Markup::number($width).' '.Markup::number($height),
            'width' => '100%',
            'role' => 'img',
            'aria-label' => $chart->title,
            'font-family' => $palette->font(),
            'font-size' => $options->size->fontSize(),
        ]);
        $svg->element('title', $chart->title);
        if (null !== $chart->description) {
            $svg->element('desc', $chart->description);
        }
        $svg->empty('rect', ['width' => $width, 'height' => $height, 'fill' => $palette->background()]);

        if ($chart->isEmpty()) {
            $this->drawEmptyState($svg, $chart->emptyMessage ?? $messages->empty, $palette, $options->size);
        } else {
            try {
                (new BarChartRenderer($chart, $theme, $palette, $options->size))->draw($svg);
            } catch (\RangeException $exception) {
                throw new InvalidChartException(\sprintf('Chart "%s": %s', $chart->title, $exception->getMessage()), previous: $exception);
            }
        }

        return $svg->end()->toString();
    }

    private function drawEmptyState(Markup $svg, string $message, Palette $palette, Size $size): void
    {
        $content = TextMeasurer::truncate($message, $size->width() - 2 * CartesianLayout::PADDING, $size->fontSize());

        $svg->start('text', [
            'x' => $size->width() / 2,
            'y' => Text::centeredBaseline($size->height() / 2, $size->fontSize()),
            'text-anchor' => 'middle',
            'fill' => $palette->mutedText(),
        ]);
        if ($content !== $message) {
            $svg->element('title', $message);
        }
        $svg->text($content)->end();
    }
}
