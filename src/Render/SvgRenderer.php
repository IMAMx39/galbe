<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Layout\CartesianLayout;
use Imamx95\Galbe\Layout\Text;
use Imamx95\Galbe\Layout\TextMeasurer;
use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Model\DonutChart;
use Imamx95\Galbe\Model\HorizontalBarChart;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Model\LineChart;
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
        $common = $chart->options();
        $theme = ($common->theme ?? $this->defaultTheme)->definition();
        $canvas = new Canvas($theme, new Palette($theme, $cssVariables), $options->size, $messages);
        $chart->validate();
        $drawing = $chart->isEmpty() ? null : self::drawing($chart, $canvas);

        $frame = $drawing?->frame() ?? Frame::ofSize($options->size);

        $svg = $canvas->svg;
        $svg->start('svg', [
            'xmlns' => 'http://www.w3.org/2000/svg',
            'viewBox' => '0 0 '.Markup::number($frame->width).' '.Markup::number($frame->height),
            'width' => '100%',
            'role' => 'img',
            'aria-label' => $common->title,
            'font-family' => $canvas->palette->font(),
            'font-size' => $canvas->fontSize,
        ]);
        $svg->element('title', $common->title);
        if (null !== $common->description) {
            $svg->element('desc', $common->description);
        }
        $svg->empty('rect', ['width' => $frame->width, 'height' => $frame->height, 'fill' => $canvas->palette->background()]);

        if (null === $drawing) {
            self::drawEmptyState($canvas, $common->emptyMessage ?? $messages->empty, $frame);
        } else {
            try {
                $drawing->draw();
            } catch (\RangeException $exception) {
                throw new InvalidChartException(\sprintf('Chart "%s": %s', $common->title, $exception->getMessage()), previous: $exception);
            }
        }

        return $svg->end()->toString();
    }

    private static function drawing(ChartInterface $chart, Canvas $canvas): DrawingInterface
    {
        return match (true) {
            $chart instanceof BarChart && $chart->isStacked() => new StackedBarDrawing($chart, $canvas),
            $chart instanceof BarChart => new GroupedBarDrawing($chart, $canvas),
            $chart instanceof HorizontalBarChart => new HorizontalBarDrawing($chart, $canvas),
            $chart instanceof DonutChart => new DonutDrawing($chart, $canvas),
            $chart instanceof LineChart => new LineDrawing($chart, $canvas),
            default => throw new \LogicException(\sprintf('Charts of type "%s" cannot be drawn.', $chart::class)),
        };
    }

    private static function drawEmptyState(Canvas $canvas, string $message, Frame $frame): void
    {
        $content = TextMeasurer::truncate($message, $frame->width - 2 * CartesianLayout::PADDING, $canvas->fontSize);
        $y = Text::centeredBaseline($frame->height / 2, $canvas->fontSize);

        $canvas->texts(
            [new Text($content, $frame->width / 2, $y, 'middle', $content === $message ? null : $message)],
            $canvas->palette->mutedText(),
        );
    }
}
