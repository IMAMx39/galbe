<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Model;

use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Model\LineChart;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Chart::class)]
#[CoversClass(LineChart::class)]
final class LineChartTest extends TestCase
{
    public function testConserveToutesLesOptions(): void
    {
        $chart = self::line()->area()->smooth()->startAt(5)->compareTo('2025', [8, 9])->theme(Theme::Soft)->series('Service', [6, 7]);
        $chart->validate();

        self::assertTrue($chart->hasArea());
        self::assertTrue($chart->isSmooth());
        self::assertSame(5, $chart->start());
        self::assertSame('2025', $chart->data()->comparison?->name);
        self::assertSame(Theme::Soft, $chart->options()->theme);
        self::assertCount(2, $chart->data()->series);
    }

    public function testRefuseUneDeuxiemeComparaison(): void
    {
        $chart = self::line()->compareTo('2025', [1, 2]);

        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('only one comparison');

        $chart->compareTo('2024', [1, 2]);
    }

    public function testRefuseUneSerieDuNomDeLaComparaison(): void
    {
        $chart = self::line()->compareTo('2025', [1, 2]);

        $this->expectException(InvalidChartException::class);

        $chart->series('2025', [1, 2]);
    }

    public function testRefuseUnDepartNonFini(): void
    {
        $this->expectException(InvalidChartException::class);

        self::line()->startAt(\INF);
    }

    #[DataProvider('graphiquesIncoherents')]
    public function testRefuseUnGraphiqueIncoherent(LineChart $chart, string $message): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage($message);

        $chart->validate();
    }

    /**
     * @return iterable<string, array{LineChart, string}>
     */
    public static function graphiquesIncoherents(): iterable
    {
        yield 'valeur sous le départ' => [self::line()->startAt(11), 'series "Vente" has the value 10, below the start of the axis 11'];
        yield 'comparaison sous le départ' => [self::line()->startAt(5)->compareTo('2025', [4, 9]), 'series "2025" has the value 4'];
        yield 'comparaison trop courte' => [self::line()->compareTo('2025', [4]), 'series "2025" has 1 value(s)'];
        yield 'sept courbes' => [array_reduce(range(1, 6), static fn (LineChart $chart, int $i): LineChart => $chart->series('S'.$i, [1, 2]), self::line()), 'lines accept at most 6'];
    }

    private static function line(): LineChart
    {
        return Chart::line('CA')->labels(['T1', 'T2'])->series('Vente', [10, 20]);
    }

    public function testLeDepartAccepteUnNombreEnTexte(): void
    {
        self::assertSame(3.5, self::line()->startAt('3.5')->start());
    }

    public function testUnDepartEnTexteNonNumeriqueEstRefuse(): void
    {
        $this->expectException(InvalidChartException::class);
        self::line()->startAt('3 €');
    }

    public function testLeThemeDecideSansChoixExplicite(): void
    {
        self::assertNull(self::line()->hasArea());
        self::assertNull(self::line()->isSmooth());
        self::assertFalse(self::line()->area(false)->smooth(false)->hasArea());
        self::assertFalse(self::line()->smooth(false)->area()->isSmooth());
    }
}
