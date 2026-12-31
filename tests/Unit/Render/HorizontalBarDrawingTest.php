<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\Format;
use Imamx95\Galbe\Model\HorizontalBarChart;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Render\Bar;
use Imamx95\Galbe\Render\HorizontalBarDrawing;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(Bar::class)]
#[CoversClass(HorizontalBarChart::class)]
#[CoversClass(HorizontalBarDrawing::class)]
final class HorizontalBarDrawingTest extends SvgTestCase
{
    #[DataProvider('themes')]
    public function testSnapshot(Theme $theme): void
    {
        self::assertMatchesSnapshot('horizontal-bar-'.$theme->value, Chart::horizontalBar('CA')
            ->labels(['Développement commercial international', 'Achats', 'Ventes'])
            ->series('CA', [70000, -12000, null])
            ->format(Format::currency('EUR', compact: true))
            ->theme($theme));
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

    public function testValeurAuBoutDeLaBarre(): void
    {
        $xpath = self::xpath(self::svg(Chart::horizontalBar('CA')->labels(['A', 'B', 'C', 'D'])->series('CA', [10, -5, 0, null])));

        self::assertCount(2, self::all($xpath, '//s:path'));
        self::assertSame(['10', '-5', '0'], self::texts($xpath, '//s:g[not(@data-galbe)][3]/s:text'));

        $zero = (float) self::all($xpath, '//s:line')[0]->getAttribute('x1');
        self::assertGreaterThan($zero, (float) self::all($xpath, '//s:text[.="10"]')[0]->getAttribute('x'));
        self::assertLessThan($zero, (float) self::all($xpath, '//s:text[.="-5"]')[0]->getAttribute('x'));
    }

    public function testGranditPourGarderTousLesLibelles(): void
    {
        $xpath = self::xpath(self::svg(Chart::horizontalBar('CA')->labels(range(1, 50))->series('CA', range(1, 50))));

        self::assertCount(100, self::all($xpath, '//s:text'));
        self::assertSame('0 0 640 1104', self::all($xpath, '/s:svg')[0]->getAttribute('viewBox'));
    }

    public function testRefuseUneDeuxiemeSerie(): void
    {
        $chart = Chart::horizontalBar('CA')->labels(['A'])->series('Vente', [1]);

        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('horizontal bars accept a single series, "Service" cannot be added');

        $chart->series('Service', [2]);
    }

    public function testRefuseDesLongueursDifferentes(): void
    {
        $this->expectException(InvalidChartException::class);

        self::svg(Chart::horizontalBar('CA')->labels(['A'])->series('Vente', [1, 2]));
    }

    public function testRefuseUnEcartNonRepresentable(): void
    {
        $this->expectException(InvalidChartException::class);

        self::svg(Chart::horizontalBar('CA')->labels(['A', 'B'])->series('Vente', [-1.5e308, 1.5e308]));
    }

    /**
     * @param non-empty-list<int|float|null> $values
     */
    #[DataProvider('casLimites')]
    public function testDessineLesCasLimites(array $values): void
    {
        self::assertCanBeDrawn(Chart::horizontalBar('CA')->labels(array_keys($values))->series('CA', $values)->format(Format::currency('EUR')));
    }

    /**
     * @return iterable<string, array{non-empty-list<int|float|null>}>
     */
    public static function casLimites(): iterable
    {
        yield 'une seule valeur' => [[5]];
        yield 'toutes nulles' => [[0, 0]];
        yield 'toutes négatives' => [[-5, -1]];
        yield 'textes très larges' => [[-1234567890.5, 1234567890.5]];
        yield 'infimes' => [[1e-300, 2e-300]];
        yield 'manquantes sauf une' => [[null, 3, null]];
    }
}
