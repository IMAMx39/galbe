<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

use Imamx95\Galbe\Model\BarChart;

/**
 * Writes the data of a chart as an HTML table, with complete labels.
 *
 * @internal
 */
final class TableRenderer
{
    private function __construct()
    {
    }

    public static function draw(Markup $html, BarChart $chart, Messages $messages): void
    {
        $html->start('table')->element('caption', $chart->title);

        $html->start('thead')->start('tr')->element('th', $messages->category, ['scope' => 'col']);
        foreach ($chart->series as $series) {
            $html->element('th', $series->name, ['scope' => 'col']);
        }
        $html->end()->end();

        $html->start('tbody');
        foreach ($chart->formattedLabels() as $category => $label) {
            $html->start('tr')->element('th', $label, ['scope' => 'row']);
            foreach ($chart->series as $series) {
                $value = $series->values[$category] ?? null;
                $html->element('td', null === $value ? $messages->missing : $chart->format->format($value));
            }
            $html->end();
        }
        $html->end()->end();
    }
}
