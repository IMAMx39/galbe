<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Entry point: each method creates a chart of the requested type.
 */
final class Chart
{
    private function __construct()
    {
    }

    /**
     * @throws InvalidChartException if the title is empty
     */
    public static function bar(string $title): BarChart
    {
        return new BarChart(new ChartOptions($title));
    }

    /**
     * @throws InvalidChartException if the title is empty
     */
    public static function horizontalBar(string $title): HorizontalBarChart
    {
        return new HorizontalBarChart(new ChartOptions($title));
    }

    /**
     * @throws InvalidChartException if the title is empty
     */
    public static function donut(string $title): DonutChart
    {
        return new DonutChart(new ChartOptions($title));
    }

    /**
     * @throws InvalidChartException if the title is empty
     */
    public static function line(string $title): LineChart
    {
        return new LineChart(new ChartOptions($title));
    }
}
