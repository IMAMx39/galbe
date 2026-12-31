<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\Format;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Model\SparklineChart;
use Imamx95\Galbe\Render\Curve;
use Imamx95\Galbe\Render\Frame;
use Imamx95\Galbe\Render\HtmlRenderer;
use Imamx95\Galbe\Render\SparklineDrawing;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(Curve::class)]
#[CoversClass(Frame::class)]
#[CoversClass(SparklineChart::class)]
#[CoversClass(SparklineDrawing::class)]
final class SparklineDrawingTest extends SvgTestCase
{
    #[DataProvider('themes')]
    public function testSnapshot(Theme $theme): void
    {
        self::assertMatchesSnapshot('sparkline-'.$theme->value, Chart::sparkline('CA', [42, 48, 45, 53])->theme($theme));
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

    public function testUtiliseToutLeCadreEtMarqueLeDernierPoint(): void
    {
        $svg = self::svg(Chart::sparkline('CA', [10, 30, 20]));
        $xpath = self::xpath($svg);

        self::assertStringContainsString('viewBox="0 0 120 32" width="120" height="32"', $svg);
        self::assertCount(0, self::all($xpath, '//s:rect'), 'Pas de fond.');
        self::assertSame('M4 28L60 4L116 16', self::all($xpath, '//s:path')[0]->getAttribute('d'));
        $points = self::all($xpath, '//s:circle');
        self::assertCount(1, $points);
        self::assertSame(['116', '16'], [$points[0]->getAttribute('cx'), $points[0]->getAttribute('cy')]);
    }

    public function testUneValeurManquanteFaitUnTrou(): void
    {
        $xpath = self::xpath(self::svg(Chart::sparkline('CA', [1, 2, null, 3, null, 2, 3, null])));

        self::assertCount(2, self::all($xpath, '//s:path'));
        $points = self::all($xpath, '//s:circle');
        self::assertCount(2, $points, 'La valeur isolée et la dernière valeur connue.');
        self::assertSame('100', $points[1]->getAttribute('cx'));
    }

    public function testValeursEgalesOuSeuleAuMilieu(): void
    {
        self::assertStringContainsString('d="M4 16L116 16"', self::svg(Chart::sparkline('CA', [0, 0])));
        self::assertStringContainsString('cx="60" cy="16"', self::svg(Chart::sparkline('CA', [5])));
    }

    public function testDecritSesValeurs(): void
    {
        $chart = Chart::sparkline('CA', [1, null, '2.5'])->format(Format::currency('EUR'));

        self::assertStringContainsString('<desc>€1.00 ; €2.50</desc>', self::svg($chart));
        self::assertStringContainsString('<desc>En hausse</desc>', self::svg($chart->description('En hausse')));
        self::assertStringContainsString('<desc>… 9 ; 10 ; 11 ; 12 ; 13 ; 14 ; 15 ; 16 ; 17 ; 18 ; 19 ; 20</desc>', self::svg(Chart::sparkline('CA', range(1, 20))));
    }

    public function testSAfficheDansUneLigneDeTexte(): void
    {
        $renderer = new HtmlRenderer(new SvgRenderer(Theme::Brand));
        $chart = Chart::sparkline('CA', [1, null]);

        $html = $renderer->render($chart);
        self::assertStringStartsWith('<span class="galbe galbe-inline"><svg', $html);
        self::assertStringNotContainsString('<table', $html);

        $html = $renderer->render($chart, tableVisible: true);
        self::assertStringStartsWith('<figure', $html);
        self::assertStringContainsString('<th scope="row">2</th><td>Missing</td>', $html);
    }

    public function testEtatVideDansLePetitCadre(): void
    {
        foreach ([[], [null, null]] as $values) {
            $svg = self::svg(Chart::sparkline('CA', $values));

            self::assertStringContainsString('width="120" height="32"', $svg);
            self::assertStringContainsString('<desc>No data</desc>', $svg);
            self::assertStringContainsString('>No data</text>', $svg);
        }
    }

    /**
     * @param array<int|float|string|null> $values
     */
    #[DataProvider('valeursInvalides')]
    public function testRefuseUneValeurInvalideDesLAppel(array $values): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('value #2 must be a finite number or null');

        Chart::sparkline('CA', $values);
    }

    /**
     * @return iterable<string, array{array<int|float|string|null>}>
     */
    public static function valeursInvalides(): iterable
    {
        yield 'infini' => [[1, \INF]];
        yield 'texte' => [[1, 'abc']];
    }

    public function testDessineLesValeursExtremes(): void
    {
        self::assertCanBeDrawn(Chart::sparkline('CA', [-1.7e308, 1.7e308, 0]));
        self::assertCanBeDrawn(Chart::sparkline('CA', [0, 5e-324]));
        self::assertCanBeDrawn(Chart::sparkline('CA', range(1, 1000)));
    }
}
