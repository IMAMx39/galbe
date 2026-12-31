<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\DonutChart;
use Imamx95\Galbe\Model\DonutPart;
use Imamx95\Galbe\Model\Format;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Render\DonutDrawing;
use Imamx95\Galbe\Render\HtmlRenderer;
use Imamx95\Galbe\Render\Share;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(DonutChart::class)]
#[CoversClass(DonutDrawing::class)]
#[CoversClass(DonutPart::class)]
#[CoversClass(Share::class)]
final class DonutDrawingTest extends SvgTestCase
{
    #[DataProvider('themes')]
    public function testSnapshot(Theme $theme): void
    {
        self::assertMatchesSnapshot('donut-'.$theme->value, self::donut([500, 300, 200])->format(Format::currency('EUR', 0))->theme($theme));
    }

    /**
     * @return iterable<string, array{Theme}>
     */
    public static function themes(): iterable
    {
        foreach (Theme::cases() as $theme) {
            yield $theme->value => [$theme];
        }
    }

    public function testTotalAuCentreEtPourcentagesEnLegende(): void
    {
        $svg = self::svg(self::donut([1, 1, 1]));

        self::assertStringContainsString('>3</text>', $svg);
        self::assertStringContainsString('>Total</text>', $svg);
        self::assertSame(3, substr_count($svg, '>33.3%</text>'));
        self::assertStringContainsString('>Parts</text>', self::svg(self::donut([1, 1, 1])->centerLabel('Parts')));
    }

    public function testUneSeulePartFaitUnAnneauComplet(): void
    {
        foreach ([[5], [0, 5, 0]] as $values) {
            $xpath = self::xpath(self::svg(self::donut($values)));

            $rings = self::all($xpath, '//s:path');
            self::assertCount(1, $rings);
            self::assertSame(2, substr_count($rings[0]->getAttribute('d'), 'Z'), 'Deux cercles : le bord et le trou.');
        }
    }

    public function testUnePartNulleResteEnLegende(): void
    {
        $xpath = self::xpath(self::svg(self::donut([5, 0, 5])));

        self::assertCount(2, self::all($xpath, '//s:path'));
        self::assertCount(1, self::all($xpath, '//s:text[.="P2"]'));
        self::assertCount(1, self::all($xpath, '//s:text[.="0%"]'));
    }

    public function testRegroupeAuDelaDeSixParts(): void
    {
        $chart = self::donut([10, 1, 30, 2, 40, 50, 60]);

        self::assertStringNotContainsString('Others', self::svg(self::donut([1, 2, 3, 4, 5, 6])));
        self::assertSame(['P1', 'P3', 'P5', 'P6', 'P7', 'Others'], array_map(static fn (DonutPart $part): string => $part->name, $chart->parts('Others')));
        self::assertSame(3.0, $chart->parts('Others')[5]->value);

        $html = (new HtmlRenderer(new SvgRenderer(Theme::Brand)))->render($chart);
        self::assertStringContainsString('<th scope="row">P2</th><td>1</td><td>0.5%</td>', $html, 'Le tableau garde le détail.');
    }

    public function testTotalSousLaLegendeQuandIlNeTientPas(): void
    {
        $svg = self::svg(self::donut([1e15])->format(Format::currency('EUR', 10)));

        self::assertStringContainsString('€1,000,000,000,000,000.0000000000', $svg);
        self::assertStringNotContainsString('font-weight', $svg);
    }

    #[DataProvider('pourcentages')]
    public function testPourcentagesSansArrondiTrompeur(float $share, string $expected): void
    {
        self::assertSame($expected, Share::format($share));
    }

    /**
     * @return iterable<array{float, string}>
     */
    public static function pourcentages(): iterable
    {
        yield [0.0, '0%'];
        yield [0.0001, '< 0.1%'];
        yield [0.5, '50%'];
        yield [0.1234, '12.3%'];
        yield [0.99999, '99.9%'];
        yield [1.0, '100%'];
        yield [1.25, '125%'];
        yield [-0.05, '-5%'];
    }

    public function testTotalNulDonneLEtatVide(): void
    {
        self::assertStringContainsString('>No data</text>', self::svg(self::donut([0, 0])));
        self::assertStringContainsString('>No data</text>', self::svg(self::donut([null, null])));
        self::assertStringContainsString('>No data</text>', self::svg(Chart::donut('CA')));
    }

    public function testRefuseUneValeurNegativeDesLAppel(): void
    {
        $chart = Chart::donut('CA');

        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('Chart "CA": value #2 is negative');

        $chart->series('CA', [1, -1]);
    }

    public function testRefuseUneValeurManquante(): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('value #2 is missing');

        self::svg(self::donut([1, null]));
    }

    public function testRefuseUneDeuxiemeSerie(): void
    {
        $chart = self::donut([1]);

        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('donuts accept a single series');

        $chart->series('Autre', [1]);
    }

    public function testRefuseUnTotalNonRepresentable(): void
    {
        $this->expectException(InvalidChartException::class);

        self::svg(self::donut([1.5e308, 1.5e308]));
    }

    /**
     * @param list<int|float> $values
     */
    #[DataProvider('casLimites')]
    public function testDessineLesCasLimites(array $values): void
    {
        self::assertCanBeDrawn(self::donut($values));
        self::assertCanBeDrawn(self::donut($values)->labels(array_fill(0, \count($values), 'Développement commercial international'))->centerLabel(str_repeat('Total ', 20)));
    }

    /**
     * @return iterable<string, array{list<int|float>}>
     */
    public static function casLimites(): iterable
    {
        yield 'part infime' => [[1e-9, 1]];
        yield 'moitiés' => [[1, 1]];
        yield 'cent parts' => [range(1, 100)];
        yield 'infimes' => [[1e-300, 1e-300]];
    }

    /**
     * @param list<int|float|null> $values
     */
    private static function donut(array $values): DonutChart
    {
        return Chart::donut('CA')
            ->labels(array_map(static fn (int $index): string => 'P'.($index + 1), array_keys($values)))
            ->series('CA', $values);
    }
}
