<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Model\InvalidChartException;

/**
 * Writes a chart for a web page: the SVG, then its data as a table.
 *
 * The table is visually hidden by the stylesheet of the bundle.
 *
 * @internal
 */
final readonly class HtmlRenderer
{
    public function __construct(private SvgRenderer $svg)
    {
    }

    /**
     * @throws InvalidChartException
     */
    public function render(ChartInterface $chart, RenderOptions $options = new RenderOptions(), Messages $messages = new Messages(), bool $tableVisible = false): string
    {
        $svg = $this->svg->render($chart, $options, messages: $messages);

        $table = new Markup();
        if ($chart instanceof BarChart && !$chart->isEmpty()) {
            $table->start('div', ['class' => $tableVisible ? 'galbe-table galbe-table-visible' : 'galbe-table']);
            TableRenderer::draw($table, $chart, $messages);
            $table->end();
        }

        return '<figure class="galbe">'.$svg.$table->toString().'</figure>';
    }
}
