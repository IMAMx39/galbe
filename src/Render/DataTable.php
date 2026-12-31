<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Model\Dataset;
use Imamx95\Galbe\Model\DonutChart;
use Imamx95\Galbe\Model\HorizontalBarChart;
use Imamx95\Galbe\Model\LineChart;
use Imamx95\Galbe\Model\NumberFormat;
use Imamx95\Galbe\Model\ProgressChart;
use Imamx95\Galbe\Model\SparklineChart;
use Imamx95\Galbe\Model\Stack;

/**
 * Data of a chart as a table, with complete labels.
 *
 * @internal
 */
final readonly class DataTable
{
    /**
     * @param list<string>       $columns header of each column, empty when the rows are enough
     * @param list<list<string>> $rows    cells of each row, the first one being its header
     */
    private function __construct(
        private string $caption,
        private array $columns,
        private array $rows,
    ) {
    }

    public static function create(ChartInterface $chart, Messages $messages): self
    {
        return match (true) {
            $chart instanceof BarChart && $chart->isStacked() => self::withTotals(self::fromDataset($chart, $chart->data(), $messages), $chart, $messages),
            $chart instanceof BarChart, $chart instanceof HorizontalBarChart, $chart instanceof LineChart => self::fromDataset($chart, $chart->data(), $messages),
            $chart instanceof DonutChart => self::withShares(self::fromDataset($chart, $chart->data(), $messages), $chart, $messages),
            $chart instanceof SparklineChart => self::fromSparkline($chart, $messages),
            $chart instanceof ProgressChart => self::fromProgress($chart, $messages),
            default => throw new \LogicException(\sprintf('Charts of type "%s" have no table.', $chart::class)),
        };
    }

    public function draw(Markup $html): void
    {
        $html->start('table')->element('caption', $this->caption);

        if ([] !== $this->columns) {
            $html->start('thead')->start('tr');
            foreach ($this->columns as $column) {
                $html->element('th', $column, ['scope' => 'col']);
            }
            $html->end()->end();
        }

        $html->start('tbody');
        foreach ($this->rows as $row) {
            $html->start('tr');
            foreach ($row as $index => $cell) {
                0 === $index ? $html->element('th', $cell, ['scope' => 'row']) : $html->element('td', $cell);
            }
            $html->end();
        }
        $html->end()->end();
    }

    private static function fromDataset(ChartInterface $chart, Dataset $data, Messages $messages): self
    {
        $format = $chart->options()->format;
        $columns = [$messages->category];
        foreach ($data->all() as $series) {
            $columns[] = $series->name;
        }

        $rows = [];
        foreach ($data->formattedLabels() as $category => $label) {
            $row = [$label];
            foreach ($data->all() as $series) {
                $row[] = self::cell($format, $series->values[$category] ?? null, $messages);
            }
            $rows[] = $row;
        }

        return new self($chart->options()->title, $columns, $rows);
    }

    /**
     * A sparkline has no labels: its values are numbered.
     */
    private static function fromSparkline(SparklineChart $chart, Messages $messages): self
    {
        $rows = [];
        foreach ($chart->values() as $index => $value) {
            $rows[] = [(string) ($index + 1), self::cell($chart->options()->format, $value, $messages)];
        }

        return new self($chart->title, ['#', $messages->value], $rows);
    }

    private static function fromProgress(ProgressChart $chart, Messages $messages): self
    {
        $format = $chart->options()->format;

        return new self($chart->title, [], [
            [$messages->value, $format->format($chart->value)],
            [$messages->target, $format->format($chart->target)],
            [$messages->share, Share::format($chart->share())],
        ]);
    }

    private static function withTotals(self $table, BarChart $chart, Messages $messages): self
    {
        $rows = $table->rows;
        foreach (Stack::fromSeries($chart->data()->series) as $category => $stack) {
            $total = self::cell($chart->options()->format, $stack->total, $messages);
            $rows[$category][] = $stack->partial ? $total.' ('.$messages->partial.')' : $total;
        }

        return new self($table->caption, [...$table->columns, $messages->total], $rows);
    }

    private static function withShares(self $table, DonutChart $chart, Messages $messages): self
    {
        $rows = $table->rows;
        foreach ($chart->parts() as $index => $part) {
            $rows[$index][] = Share::format($part->share);
        }

        return new self($table->caption, [...$table->columns, $messages->share], $rows);
    }

    private static function cell(NumberFormat $format, int|float|null $value, Messages $messages): string
    {
        return null === $value ? $messages->missing : $format->format($value);
    }
}
