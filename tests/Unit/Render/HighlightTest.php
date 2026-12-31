<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\DonutChart;
use Imamx95\Galbe\Model\HorizontalBarChart;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Model\LineChart;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * highlight() on every chart that has it.
 */
#[CoversNothing]
final class HighlightTest extends SvgTestCase
{
    private const FADED = '//s:path[@opacity]';
    private const BOLD = '//s:text[@font-weight="bold"]';

    public function testEditorialGriseLesAutresValeurs(): void
    {
        foreach ([Chart::bar('CA'), Chart::horizontalBar('CA')] as $chart) {
            $chart = $chart->labels(['A', 'B', 'C'])->series('CA', [1, 2, 3])->theme(Theme::Editorial);
            self::assertCount(0, self::all(self::xpath(self::svg($chart)), self::FADED), 'Sans mise en avant, rien n\'est grisé.');

            $xpath = self::xpath(self::svg($chart->highlight(1)));
            $faded = self::all($xpath, self::FADED);
            self::assertCount(2, $faded);
            self::assertStringContainsString('--galbe-muted-text', $faded[0]->getAttribute('fill'));
            self::assertSame(['2'], self::texts($xpath, self::BOLD));
        }
    }

    public function testPlusieursSeriesGardentLeurCouleur(): void
    {
        foreach (Theme::cases() as $theme) {
            $chart = Chart::bar('CA')->labels(['A', 'B', 'C'])->series('X', [1, 2, 3])->series('Y', [1, 2, 3])->theme($theme)->highlight(0);
            foreach ([$chart, $chart->stacked()] as $variant) {
                $faded = self::all(self::xpath(self::svg($variant)), self::FADED);

                self::assertCount(4, $faded);
                self::assertSame('', $faded[0]->getAttribute('fill'), 'La couleur reste celle de la série.');
            }
        }
    }

    public function testCourbeMarqueLeDernierPointOuUnAutre(): void
    {
        $chart = Chart::line('CA')->labels(['A', 'B', 'C'])->series('CA', [1, 5, 3]);

        $xpath = self::xpath(self::svg($chart->highlight(1)));
        self::assertCount(1, self::all($xpath, '//s:circle'));
        self::assertCount(1, self::all($xpath, '//s:g[@opacity]'));
        self::assertSame(['5'], self::texts($xpath, self::BOLD));

        self::assertSame(['3'], self::texts(self::xpath(self::svg($chart->highlight(2))), self::BOLD), 'Le libellé de fin n\'est pas écrit deux fois.');
        self::assertCount(2, self::all(self::xpath(self::svg($chart->series('B', [2, 2, 2])->highlight(1))), '//s:circle'));
    }

    public function testValeurManquanteMiseEnAvant(): void
    {
        self::assertCanBeDrawn(Chart::line('CA')->labels(['A', 'B', 'C'])->series('CA', [1, null, 3])->highlight(1));
        self::assertCanBeDrawn(Chart::bar('CA')->labels(['A', 'B', 'C'])->series('CA', [1, null, 3])->highlight(1));
        self::assertCanBeDrawn(Chart::horizontalBar('CA')->labels(['A', 'B', 'C'])->series('CA', [1, null, 3])->highlight(1));
    }

    public function testDonutMetEnAvantUnePartOuAutres(): void
    {
        $chart = Chart::donut('CA')->labels(['A', 'B', 'C', 'D', 'E', 'F', 'G'])->series('CA', [70, 60, 50, 40, 30, 20, 10]);

        // The first bold text is the total.
        self::assertSame(['B', '21.4%'], self::texts(self::xpath(self::svg($chart->highlight(1))), self::BOLD));
        self::assertSame(['Others', '10.7%'], self::texts(self::xpath(self::svg($chart->highlight(6))), self::BOLD));
        self::assertCount(5, self::all(self::xpath(self::svg($chart->highlight(6))), self::FADED));
    }

    public function testPistesDuThemeDouxSaufPourUneValeurManquante(): void
    {
        $tracks = '//s:path[contains(@fill, "--galbe-grid")]';
        foreach ([Chart::bar('CA'), Chart::bar('CA')->stacked(), Chart::horizontalBar('CA')] as $chart) {
            $chart = $chart->labels(['A', 'B', 'C'])->series('CA', [0, null, -3]);

            self::assertCount(2, self::all(self::xpath(self::svg($chart->theme(Theme::Soft))), $tracks));
            self::assertCount(0, self::all(self::xpath(self::svg($chart)), $tracks));
        }
    }

    #[DataProvider('graphiques')]
    public function testRefuseUnePositionNegativeDesLAppel(BarChart|HorizontalBarChart|LineChart|DonutChart $chart): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('Chart "CA": the highlighted position starts at 0, -1 given.');

        $chart->highlight(-1);
    }

    #[DataProvider('graphiques')]
    public function testRefuseUnePositionInexistanteALAffichage(BarChart|HorizontalBarChart|LineChart|DonutChart $chart): void
    {
        $chart = $chart->highlight(2);
        self::assertStringContainsString('No data', self::svg($chart));
        $chart = $chart->labels(['A', 'B'])->series('CA', [1, 2]);

        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('Chart "CA": position 2 cannot be highlighted, the last one is 1.');

        self::svg($chart);
    }

    /**
     * @return iterable<string, array{BarChart|HorizontalBarChart|LineChart|DonutChart}>
     */
    public static function graphiques(): iterable
    {
        yield 'barres' => [Chart::bar('CA')];
        yield 'barres horizontales' => [Chart::horizontalBar('CA')];
        yield 'courbe' => [Chart::line('CA')];
        yield 'donut' => [Chart::donut('CA')];
    }
}
