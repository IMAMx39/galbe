<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\Format;
use Imamx95\Galbe\Model\LineChart;
use Imamx95\Galbe\Render\Curve;
use Imamx95\Galbe\Render\Frame;
use Imamx95\Galbe\Render\LineDrawing;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(LineDrawing::class)]
#[CoversClass(Curve::class)]
#[CoversClass(Frame::class)]
final class LineDrawingTest extends SvgTestCase
{
    public function testLAireEtLeLissageDuThemeSeRetirent(): void
    {
        $chart = self::line()->series('A', [10, 5, 20, 5])->theme(Theme::Soft);

        self::assertCount(1, self::all(self::xpath(self::svg($chart)), '//s:path[@fill-opacity]'));
        self::assertCount(0, self::all(self::xpath(self::svg($chart->area(false))), '//s:path[@fill-opacity]'));
        self::assertMatchesRegularExpression('/ d="[^"]*C/', self::svg($chart));
        self::assertDoesNotMatchRegularExpression('/ d="[^"]*C/', self::svg($chart->smooth(false)));
    }

    #[DataProvider('snapshots')]
    public function testSnapshot(string $name, LineChart $chart): void
    {
        self::assertMatchesSnapshot($name, $chart);
    }

    /**
     * @return iterable<string, array{string, LineChart}>
     */
    public static function snapshots(): iterable
    {
        foreach (Theme::cases() as $theme) {
            $name = 'line-'.$theme->value;
            yield $name => [$name, self::line()
                ->series('Vente', [42, null, 45, 53])
                ->series('Service', [20, 24, 22, 30])
                ->compareTo('2025', [38, 40, 41, 45])
                ->theme($theme)];
        }
    }

    public function testUneValeurManquanteInterromptLaCourbe(): void
    {
        $xpath = self::xpath(self::svg(self::line()->series('CA', [10, 20, null, 30])));

        self::assertCount(1, self::all($xpath, '//s:path'));
        self::assertCount(1, self::all($xpath, '//s:circle'), 'La valeur isolée reste visible.');
    }

    public function testUneSeuleValeurEstUnPoint(): void
    {
        $xpath = self::xpath(self::svg(Chart::line('CA')->labels(['2026'])->series('CA', [12])));

        self::assertCount(0, self::all($xpath, '//s:path'));
        self::assertCount(1, self::all($xpath, '//s:circle'));
    }

    public function testDerniereValeurAuBoutDUneCourbeSeule(): void
    {
        $svg = self::svg(self::line()->series('CA', [10, 20, 37, null])->format(Format::currency('EUR', 0)));

        self::assertStringContainsString('>€37</text>', $svg);
        self::assertStringNotContainsString('<rect x=', $svg, 'Pas de repère de couleur pour une seule courbe.');
    }

    public function testNomsAuBoutDesCourbesOuEnLegende(): void
    {
        $short = self::xpath(self::svg(self::line()->series('A', [1, 2, 3, 4])->series('B', [4, 3, 2, 1])));
        $long = self::xpath(self::svg(self::line()->series('Développement commercial international', [1, 2, 3, 4])->series('B', [4, 3, 2, 1])));

        self::assertGreaterThan(500, (float) self::all($short, '//s:text[.="B"]')[0]->getAttribute('x'));
        self::assertLessThan(500, (float) self::all($long, '//s:text[.="B"]')[0]->getAttribute('x'));
    }

    public function testUneSerieSansValeurResteEnLegende(): void
    {
        $svg = self::svg(self::line()->series('A', [1, 2, 3, 4])->series('B', [null, null, null, null]));

        self::assertStringContainsString('>B</text>', $svg);
    }

    public function testSeuleLaComparaisonEstEnPointille(): void
    {
        $xpath = self::xpath(self::svg(self::line()->series('A', [1, 2, 3, 4])->compareTo('2025', [2, 3, 4, 5])));

        self::assertCount(1, self::all($xpath, '//s:g[@stroke-dasharray]/s:path'));
        self::assertCount(1, self::all($xpath, '//s:g[@fill="none" and not(@stroke-dasharray)]/s:path'));
    }

    public function testAireFermeeSurLaLigneDeZero(): void
    {
        $xpath = self::xpath(self::svg(self::line()->series('A', [10, -10, 20, 5])->area()));
        $areas = self::all($xpath, '//s:path[@fill-opacity]');
        $zero = self::all($xpath, '//s:g[contains(@stroke, "baseline")]/s:line')[0]->getAttribute('y1');

        self::assertCount(1, $areas);
        self::assertStringEndsWith(' '.$zero.'Z', $areas[0]->getAttribute('d'));
    }

    public function testDepartDeLAxe(): void
    {
        $chart = self::line()->series('A', [96, 98, 97, 99]);

        self::assertStringContainsString('>0</text>', self::svg($chart));
        self::assertStringNotContainsString('>0</text>', self::svg($chart->startAt(95)));
        self::assertStringContainsString('>95</text>', self::svg($chart->startAt(95)));
    }

    /**
     * @param non-empty-list<float> $values
     */
    #[DataProvider('courbes')]
    public function testLeLissageNeDepassePasLesValeurs(array $values): void
    {
        $points = [];
        foreach ($values as $index => $value) {
            $points[] = [$index * 50.0, $value];
        }
        preg_match_all('/C([-\d. ]+)/', Curve::path($points, true), $matches);

        self::assertCount(\count($values) - 1, $matches[1]);
        foreach ($matches[1] as $index => $segment) {
            [, $y1, , $y2, , $end] = array_map(floatval(...), explode(' ', $segment));
            $low = min($values[$index], $values[$index + 1]) - 0.01;
            $high = max($values[$index], $values[$index + 1]) + 0.01;

            // A Bezier curve stays within its control points.
            foreach ([$y1, $y2, $end] as $y) {
                self::assertGreaterThanOrEqual($low, $y);
                self::assertLessThanOrEqual($high, $y);
            }
        }
    }

    /**
     * @return iterable<string, array{non-empty-list<float>}>
     */
    public static function courbes(): iterable
    {
        yield 'pics' => [[0.0, 100.0, 0.0, 100.0]];
        yield 'palier' => [[0.0, 50.0, 50.0, 100.0]];
        yield 'forte pente puis faible' => [[0.0, 1.0, 100.0, 101.0, 300.0]];
        yield 'deux points' => [[10.0, 20.0]];
    }

    #[DataProvider('casLimites')]
    public function testDessineLesCasLimites(LineChart $chart): void
    {
        self::assertCanBeDrawn($chart);
        self::assertCanBeDrawn($chart->smooth()->area());
    }

    /**
     * @return iterable<string, array{LineChart}>
     */
    public static function casLimites(): iterable
    {
        yield 'toutes égales' => [self::line()->series('A', [5, 5, 5, 5])];
        yield 'toutes nulles' => [self::line()->series('A', [0, 0, 0, 0])];
        yield 'égales au départ de l\'axe' => [self::line()->series('A', [5, 5, 5, 5])->startAt(5)];
        yield 'négatives' => [self::line()->series('A', [-5, -1, -3, -9])];
        yield 'départ négatif' => [self::line()->series('A', [-5, -1, -3, -9])->startAt(-10)];
        yield 'mille points' => [Chart::line('CA')->labels(range(1, 1000))->series('A', range(1, 1000))];
        yield 'comparaison seule' => [self::line()->compareTo('2025', [1, 2, 3, 4])];
        yield 'six courbes confondues' => [array_reduce(range(1, 6), static fn (LineChart $chart, int $i): LineChart => $chart->series('S'.$i, [1, 2, 3, 4]), self::line())];
    }

    private static function line(): LineChart
    {
        return Chart::line('CA')->labels(['T1', 'T2', 'T3', 'T4']);
    }
}
