<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Model\ProgressChart;
use Imamx95\Galbe\Model\SparklineChart;

/**
 * Writes a chart for a web page: the SVG, then its data as a table.
 *
 * The table is visually hidden by the stylesheet of the bundle. A sparkline and
 * a progress carry their data in their description: their table is only written
 * when it is visible.
 *
 * @internal
 */
final readonly class HtmlRenderer
{
    public function __construct(
        private SvgRenderer $svg,
        private Mode $mode = Mode::Light,
    ) {
    }

    /**
     * @throws InvalidChartException
     */
    public function render(ChartInterface $chart, RenderOptions $options = new RenderOptions(), Messages $messages = new Messages(), bool $tableVisible = false): string
    {
        $svg = $this->svg->render($chart, $options, $this->mode, $messages);
        $class = Mode::Auto === $this->mode ? 'galbe galbe-auto' : 'galbe';

        if ($chart instanceof SparklineChart && !$tableVisible) {
            return '<span class="'.$class.' galbe-inline">'.$svg.'</span>';
        }

        $table = new Markup();
        $described = $chart instanceof SparklineChart || $chart instanceof ProgressChart;
        if (!$chart->isEmpty() && ($tableVisible || !$described)) {
            $table->start('div', ['class' => $tableVisible ? 'galbe-table galbe-table-visible' : 'galbe-table']);
            DataTable::create($chart, $messages)->draw($table);
            $table->end();
        }

        return '<figure class="'.$class.'">'.$svg.$table->toString().'</figure>';
    }
}
