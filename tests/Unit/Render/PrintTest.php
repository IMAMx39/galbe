<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Render\Bar;
use Imamx95\Galbe\Render\Hatch;
use Imamx95\Galbe\Render\RenderOptions;
use Imamx95\Galbe\Render\RingSector;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Black and white variant.
 */
#[CoversClass(Bar::class)]
#[CoversClass(Hatch::class)]
#[CoversClass(RingSector::class)]
final class PrintTest extends SvgTestCase
{
    #[DataProvider('graphiques')]
    public function testSnapshot(string $name, ChartInterface $chart): void
    {
        self::assertSvgMatchesSnapshot('print-'.$name, self::print($chart, Theme::Brand));
    }

    #[DataProvider('graphiques')]
    public function testNoirEtBlancDansTousLesThemes(string $name, ChartInterface $chart): void
    {
        foreach (Theme::cases() as $theme) {
            $svg = self::print($chart, $theme);

            self::xpath($svg);
            preg_match_all('/#[0-9A-F]{6}/i', $svg, $colors);
            self::assertSame([], array_values(array_diff($colors[0], ['#000000', '#FFFFFF', '#333333', '#CCCCCC'])));
            self::assertStringNotContainsString('<pattern', $svg);
            self::assertStringNotContainsString('id=', $svg);
        }
    }

    /**
     * @return iterable<string, array{string, ChartInterface}>
     */
    public static function graphiques(): iterable
    {
        $bar = Chart::bar('CA')->labels(['A', 'B']);
        $line = Chart::line('CA')->labels(['A', 'B', 'C']);
        foreach (range(1, 6) as $index) {
            $bar = $bar->series('S'.$index, [10 + $index, 20 - $index]);
            $line = $line->series('S'.$index, [$index, null, $index * 2]);
        }

        yield 'barres' => ['bar', $bar];
        yield 'barres empilées' => ['bar-stacked', $bar->stacked()->highlight(1)];
        yield 'barres horizontales' => ['horizontal-bar', Chart::horizontalBar('CA')->labels(['A', 'B'])->series('CA', [1, -2])];
        yield 'courbes' => ['line', $line->compareTo('Avant', [1, 2, 3])->highlight(0)];
        yield 'donut' => ['donut', Chart::donut('CA')->labels(['A', 'B', 'C', 'D', 'E', 'F'])->series('CA', [6, 5, 4, 3, 2, 1])];
        yield 'donut à une part' => ['donut-single', Chart::donut('CA')->labels(['A', 'B'])->series('CA', [0, 1])];
        yield 'sparkline' => ['sparkline', Chart::sparkline('CA', [1, 3, 2])];
        yield 'progression' => ['progress', Chart::progress('CA', 1, 2)];
    }

    public function testChaqueSerieASonMotif(): void
    {
        $shape = Bar::vertical(0, 40, 40, 0, 0);
        $fills = [];
        foreach (range(0, 5) as $series) {
            $fills[] = (Hatch::isSolid($series) ? 'noir' : '').Hatch::lines($series, $shape);
        }

        self::assertCount(6, array_unique($fills));
    }

    public function testLesMarqueursSontEspaces(): void
    {
        $chart = Chart::line('CA')->labels(range(1, 200))->series('A', range(1, 200))->series('B', range(2, 201));
        $circles = self::all(self::xpath(self::print($chart, Theme::Brand)), '//s:circle');

        self::assertGreaterThan(10, \count($circles));
        self::assertLessThan(50, \count($circles));
    }

    /**
     * Every hatch line must stay inside its sector.
     */
    public function testLesHachuresNeDebordentPasDUnSecteur(): void
    {
        foreach ([[0.0, 0.5], [-1.5, 3.0], [2.0, 5.5], [1.0, 2 * \M_PI]] as [$start, $sweep]) {
            foreach ([1, 3, 4, 5] as $series) {
                $lines = Hatch::lines($series, new RingSector(100, 100, 40, 80, $start, $sweep));
                preg_match_all('/M(\S+) (\S+)L(\S+) (\S+?)(?=M|$)/', $lines, $matches, \PREG_SET_ORDER);
                self::assertNotEmpty($matches);

                foreach ($matches as [, $x1, $y1, $x2, $y2]) {
                    foreach ([0.05, 0.5, 0.95] as $ratio) {
                        $x = (float) $x1 + $ratio * ((float) $x2 - (float) $x1) - 100;
                        $y = (float) $y1 + $ratio * ((float) $y2 - (float) $y1) - 100;
                        $angle = fmod(atan2($y, $x) - $start + 4 * \M_PI, 2 * \M_PI);

                        self::assertGreaterThan(39.9, hypot($x, $y));
                        self::assertLessThan(80.1, hypot($x, $y));
                        self::assertTrue($angle < $sweep + 0.01 || $angle > 2 * \M_PI - 0.01);
                    }
                }
            }
        }
    }

    private static function print(ChartInterface $chart, Theme $theme): string
    {
        return (new SvgRenderer($theme))->render($chart, new RenderOptions(dark: true, print: true), screen: null);
    }
}
