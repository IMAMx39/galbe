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
use Imamx95\Galbe\Model\ProgressChart;
use Imamx95\Galbe\Model\SparklineChart;
use Imamx95\Galbe\Theme\ThemeInterface;

/**
 * Draws a chart of any type.
 *
 * @internal
 */
final readonly class SvgRenderer
{
    /** A longer list would be tedious to listen to. */
    private const MAX_DESCRIBED_VALUES = 12;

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

        $frame = $drawing?->frame() ?? ($chart instanceof SparklineChart ? Frame::sparkline($options->size) : Frame::ofSize($options->size));
        $emptyMessage = $common->emptyMessage ?? $messages->empty;
        $description = $common->description ?? (null === $drawing ? $emptyMessage : self::describe($chart));

        $svg = $canvas->svg;
        $svg->start('svg', [
            'xmlns' => 'http://www.w3.org/2000/svg',
            'viewBox' => '0 0 '.Markup::number($frame->width).' '.Markup::number($frame->height),
            'width' => $frame->fluid ? '100%' : $frame->width,
            'height' => $frame->fluid ? null : $frame->height,
            'role' => 'img',
            'aria-label' => $common->title,
            'font-family' => $canvas->palette->font(),
            'font-size' => $canvas->fontSize,
        ]);
        $svg->element('title', $common->title);
        if (null !== $description) {
            $svg->element('desc', $description);
        }
        if ($frame->fluid) {
            $svg->empty('rect', ['width' => $frame->width, 'height' => $frame->height, 'fill' => $canvas->palette->background()]);
        }

        if (null === $drawing) {
            self::drawEmptyState($canvas, $emptyMessage, $frame);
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
            $chart instanceof SparklineChart => new SparklineDrawing($chart, $canvas),
            $chart instanceof ProgressChart => new ProgressDrawing($chart, $canvas),
            default => throw new \LogicException(\sprintf('Charts of type "%s" cannot be drawn.', $chart::class)),
        };
    }

    /**
     * Data of the charts that are displayed without a table.
     */
    private static function describe(ChartInterface $chart): ?string
    {
        if ($chart instanceof ProgressChart) {
            return ProgressDrawing::detail($chart).' ('.Share::format($chart->share()).')';
        }
        if (!$chart instanceof SparklineChart) {
            return null;
        }

        $known = array_values(array_filter($chart->values(), static fn (int|float|null $value): bool => null !== $value));
        $texts = array_map($chart->options()->format->format(...), \array_slice($known, -self::MAX_DESCRIBED_VALUES));

        // A semicolon: many languages write decimals with a comma.
        return (\count($known) > self::MAX_DESCRIBED_VALUES ? '… ' : '').implode(' ; ', $texts);
    }

    private static function drawEmptyState(Canvas $canvas, string $message, Frame $frame): void
    {
        $content = TextMeasurer::truncate($message, $frame->width - ($frame->fluid ? 2 * CartesianLayout::PADDING : 0.0), $canvas->fontSize);
        $y = Text::centeredBaseline($frame->height / 2, $canvas->fontSize);

        $canvas->texts(
            [new Text($content, $frame->width / 2, $y, 'middle', $content === $message ? null : $message)],
            $canvas->palette->mutedText(),
        );
    }
}
