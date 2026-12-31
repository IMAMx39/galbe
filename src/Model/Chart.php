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

    /**
     * @param array<int|float|string|null> $values null means "missing value"
     *
     * @throws InvalidChartException if the title is empty or if a value is not a number
     */
    public static function sparkline(string $title, array $values): SparklineChart
    {
        return new SparklineChart(new ChartOptions($title), Series::create($title, $title, $values));
    }

    /**
     * @param int|float|string $value  number or numeric string
     * @param int|float|string $target number or numeric string, greater than zero
     *
     * @throws InvalidChartException if the title is empty, if a value is not a number or if the target is not greater than zero
     */
    public static function progress(string $title, int|float|string $value, int|float|string $target): ProgressChart
    {
        return new ProgressChart(new ChartOptions($title), $value, $target);
    }
}
