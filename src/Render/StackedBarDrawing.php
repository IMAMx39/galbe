<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Layout\CartesianLayout;
use Imamx95\Galbe\Layout\Text;
use Imamx95\Galbe\Layout\TextMeasurer;
use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\Dataset;
use Imamx95\Galbe\Model\NumberFormat;
use Imamx95\Galbe\Model\Others;
use Imamx95\Galbe\Model\Series;
use Imamx95\Galbe\Model\Stack;
use Imamx95\Galbe\Scale\LinearDomain;

/**
 * Draws stacked vertical bars: positive values above zero, negative ones below.
 *
 * @internal
 */
final readonly class StackedBarDrawing implements DrawingInterface
{
    private const PARTIAL_MARK = '*';

    /** @var list<string> */
    private array $labels;

    /** @var list<string> */
    private array $names;

    /** @var list<Stack> */
    private array $stacks;

    /** @var list<Stack> before grouping, which would hide missing values */
    private array $totals;
    private NumberFormat $format;
    private Dataset $data;

    public function __construct(BarChart $chart, private Canvas $canvas)
    {
        $this->data = $data = $chart->data();
        $this->labels = $data->formattedLabels();
        $drawn = self::group($data->series, $canvas->messages->others);
        $this->names = array_map(static fn (Series $series): string => $series->name, $drawn);
        $this->stacks = Stack::fromSeries($drawn);
        $this->totals = Stack::fromSeries($data->series);
        $this->format = $chart->options()->format;
    }

    /**
     * Groups the smallest series when there are more of them than colors.
     *
     * @param list<Series> $series
     *
     * @return list<Series>
     */
    private static function group(array $series, string $others): array
    {
        $weights = array_map(static fn (Series $item): float => array_sum(array_map(static fn (int|float|null $value): float => abs((float) $value), $item->values)), $series);
        [$kept, $grouped] = Others::split($weights);

        $result = array_map(static fn (int $index): Series => $series[$index], $kept);
        if ([] !== $grouped) {
            $result[] = Series::sum($others, array_map(static fn (int $index): Series => $series[$index], $grouped));
        }

        return $result;
    }

    public function frame(): Frame
    {
        return Frame::ofSize($this->canvas->size);
    }

    public function draw(): void
    {
        $bounds = [];
        foreach ($this->stacks as $stack) {
            $bounds[] = $stack->top;
            $bounds[] = $stack->bottom;
        }
        $domain = LinearDomain::fromValues($bounds);

        $layout = $this->layout($domain, 0.0, 0.0);
        $showTotals = $this->totalsFit($layout);
        if ($showTotals) {
            $space = $this->canvas->fontSize + GroupedBarDrawing::VALUE_GAP;
            $layout = $this->layout($domain, $space, $domain->min < 0 ? $space : 0.0);
        }

        $this->canvas->grid($layout, 0.0);
        $this->canvas->plot('columns', $layout->left, $layout->top, $layout->right, $layout->bottom);
        $this->drawSegments($layout);
        $this->canvas->baseline($layout, 0.0);
        if ($showTotals) {
            $this->drawTotals($layout);
        }
        $this->canvas->texts([...$layout->ticks, ...$layout->labels], $this->canvas->palette->mutedText());
        $this->canvas->legend($layout->legend, array_map($this->canvas->palette->series(...), array_keys($this->names)));
    }

    private function layout(LinearDomain $domain, float $spaceAbove, float $spaceBelow): CartesianLayout
    {
        return CartesianLayout::create(
            $domain,
            $this->format->formatTicks($domain->ticks),
            $this->labels,
            \count($this->names) > 1 ? $this->names : [],
            $this->canvas->size->width(),
            $this->canvas->size->height(),
            $this->canvas->fontSize,
            GroupedBarDrawing::CATEGORY_GAP,
            $spaceAbove,
            $spaceBelow,
        );
    }

    private function totalsFit(CartesianLayout $layout): bool
    {
        $available = ($layout->right - $layout->left) / $layout->categories->count - GroupedBarDrawing::VALUE_GAP;
        foreach ($this->totals as $stack) {
            if (TextMeasurer::width($this->total($stack), $this->canvas->fontSize) > $available) {
                return false;
            }
        }

        return true;
    }

    private function total(Stack $stack): string
    {
        return null === $stack->total ? '' : $this->format->format($stack->total).($stack->partial ? self::PARTIAL_MARK : '');
    }

    private function drawSegments(CartesianLayout $layout): void
    {
        $svg = $this->canvas->svg;
        $width = min($layout->categories->bandWidth, GroupedBarDrawing::MAX_BAR_WIDTH);

        $faded = $this->canvas->faded(\count($this->names) > 1);

        foreach ($this->canvas->theme->barTrack ? $this->totals : [] as $category => $stack) {
            if (null !== $stack->total) {
                $this->canvas->track(Bar::vertical($layout->categories->center($category) - $width / 2, $width, $layout->bottom, $layout->top, $this->canvas->theme->barRadius));
            }
        }

        // An outline in the background color separates two segments of similar colors.
        $svg->start('g', ['stroke' => $this->canvas->palette->background(), 'stroke-width' => 1]);
        foreach (array_keys($this->names) as $index) {
            $svg->start('g', ['fill' => $this->canvas->palette->series($index)]);
            foreach ($this->stacks as $category => $stack) {
                $segment = $stack->segments[$index];
                if (null !== $segment) {
                    $this->canvas->shape(Bar::vertical(
                        $layout->categories->center($category) - $width / 2,
                        $width,
                        $layout->values->position($segment->from),
                        $layout->values->position($segment->to),
                        $segment->outer ? $this->canvas->theme->barRadius : 0.0,
                    ), $index, $this->data->isFaded($category) ? $faded : []);
                }
            }
            $svg->end();
        }
        $svg->end();
    }

    private function drawTotals(CartesianLayout $layout): void
    {
        $texts = [];
        foreach ($this->stacks as $category => $stack) {
            $total = $this->totals[$category];
            if (null === $total->total) {
                continue;
            }
            $below = $stack->top <= 0 && $stack->bottom < 0;
            $y = $layout->values->position($below ? $stack->bottom : $stack->top);
            $texts[] = new Text(
                $this->total($total),
                $layout->categories->center($category),
                $below ? $y + $this->canvas->fontSize : $y - GroupedBarDrawing::VALUE_GAP,
                'middle',
                $total->partial ? $this->canvas->messages->partial : null,
                $category === $this->data->highlight,
            );
        }
        $this->canvas->texts($texts, $this->canvas->palette->text());
    }
}
