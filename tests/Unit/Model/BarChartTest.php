<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Model;

use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\ChartOptions;
use Imamx95\Galbe\Model\Dataset;
use Imamx95\Galbe\Model\Format;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Chart::class)]
#[CoversClass(BarChart::class)]
#[CoversClass(ChartOptions::class)]
#[CoversClass(Dataset::class)]
final class BarChartTest extends TestCase
{
    public function testConstruitUnGraphiqueComplet(): void
    {
        $chart = Chart::bar('CA 2026')
            ->labels(['T1', 'T2'])
            ->series('Vente', [70, 84])
            ->series('Service', [40, null]);

        $chart->validate();

        self::assertSame('CA 2026', $chart->title);
        self::assertSame(['T1', 'T2'], $chart->data()->labels);
        self::assertCount(2, $chart->data()->series);
        self::assertSame('Vente', $chart->data()->series[0]->name);
        self::assertSame([40, null], $chart->data()->series[1]->values);
        self::assertFalse($chart->isEmpty());
    }

    public function testChaqueMethodeRenvoieUneCopie(): void
    {
        $chart = Chart::bar('CA');
        $chart->labels(['T1']);
        $chart->series('Vente', [70]);

        self::assertSame([], $chart->data()->labels);
        self::assertSame([], $chart->data()->series);
    }

    public function testFormateLesValeursEtLesDates(): void
    {
        $chart = Chart::bar('CA')
            ->labels([new \DateTimeImmutable('2026-01-01'), 'Total'], Format::date('yyyy'))
            ->format($format = Format::percent())
            ->series('Vente', [0.5, 1]);

        self::assertSame(['2026', 'Total'], $chart->data()->formattedLabels());
        self::assertSame($format, $chart->options()->format);
    }

    public function testChoisitUnTheme(): void
    {
        self::assertNull(Chart::bar('CA')->options()->theme);
        self::assertSame(Theme::Soft, Chart::bar('CA')->theme(Theme::Soft)->labels(['T1'])->series('Vente', [1])->options()->theme);
    }

    public function testOrdreDesAppelsLibre(): void
    {
        $before = Chart::bar('CA')->labels(['T1'])->series('Vente', [70]);
        $after = Chart::bar('CA')->series('Vente', [70])->labels(['T1']);

        self::assertEquals($before, $after);
    }

    #[DataProvider('titresVides')]
    public function testRefuseUnTitreVide(string $title): void
    {
        $this->expectException(InvalidChartException::class);

        Chart::bar($title);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function titresVides(): iterable
    {
        yield 'vide' => [''];
        yield 'espaces' => [" \t\n"];
    }

    public function testRefuseDeuxSeriesDeMemeNom(): void
    {
        $chart = Chart::bar('CA')->series('Vente', [70]);

        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('Chart "CA": series "Vente" already exists.');

        $chart->series('Vente', [80]);
    }

    public function testRefuseUneValeurInvalideDesLAppel(): void
    {
        $chart = Chart::bar('CA');

        $this->expectException(InvalidChartException::class);

        $chart->series('Vente', [70, \NAN]);
    }

    #[DataProvider('graphiquesIncoherents')]
    public function testRefuseUnGraphiqueIncoherentALAffichage(BarChart $chart, string $message): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage($message);

        $chart->validate();
    }

    /**
     * @return iterable<string, array{BarChart, string}>
     */
    public static function graphiquesIncoherents(): iterable
    {
        yield 'séries de longueurs différentes' => [
            Chart::bar('CA')->labels(['T1', 'T2'])->series('Vente', [70, 84])->series('Service', [40]),
            'Chart "CA": series "Service" has 1 value(s) but series "Vente" has 2.',
        ];
        yield 'une seule série sans valeurs' => [
            Chart::bar('CA')->labels(['T1'])->series('Vente', [70])->series('Service', []),
            'series "Service" has 0 value(s)',
        ];
        yield 'pas assez de libellés' => [
            Chart::bar('CA')->labels(['T1'])->series('Vente', [70, 84]),
            'Chart "CA": 1 label(s) given for 2 value(s) in series "Vente".',
        ];
        yield 'libellés absents' => [
            Chart::bar('CA')->series('Vente', [70, 84]),
            '0 label(s) given for 2 value(s)',
        ];
        yield 'sept séries' => [
            self::withSeries(7),
            'Chart "CA": 7 series given, grouped bars accept at most 6.',
        ];
    }

    public function testLesBarresEmpileesAcceptentPlusDeSixSeries(): void
    {
        $chart = self::withSeries(7)->stacked();
        $chart->validate();

        self::assertTrue($chart->isStacked());
        self::assertTrue($chart->format(Format::percent())->isStacked());
    }

    public function testAccepteSixSeries(): void
    {
        $chart = self::withSeries(6);
        $chart->validate();

        self::assertCount(6, $chart->data()->series);
    }

    #[DataProvider('graphiquesVides')]
    public function testAccepteUnGraphiqueVide(BarChart $chart): void
    {
        $chart->validate();

        self::assertTrue($chart->isEmpty());
    }

    /**
     * @return iterable<string, array{BarChart}>
     */
    public static function graphiquesVides(): iterable
    {
        yield 'aucune série' => [Chart::bar('CA')];
        yield 'libellés sans série' => [Chart::bar('CA')->labels(['T1'])];
        yield 'série sans valeurs' => [Chart::bar('CA')->labels(['T1'])->series('Vente', [])];
        yield 'valeurs toutes manquantes' => [Chart::bar('CA')->labels(['T1'])->series('Vente', [null])];
        yield 'valeurs manquantes sans libellés' => [Chart::bar('CA')->series('Vente', [null, null])];
    }

    private static function withSeries(int $count): BarChart
    {
        $chart = Chart::bar('CA')->labels(['T1']);
        for ($i = 1; $i <= $count; ++$i) {
            $chart = $chart->series('Série '.$i, [$i]);
        }

        return $chart;
    }
}
