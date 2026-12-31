<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Model;

use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Model\Series;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Series::class)]
final class SeriesTest extends TestCase
{
    public function testConserveLesNombresEtLesValeursManquantes(): void
    {
        $series = Series::create('CA', 'Vente', [70, -1.5, null, 0]);

        self::assertSame('Vente', $series->name);
        self::assertSame([70, -1.5, null, 0], $series->values);
    }

    public function testConvertitLesChainesNumeriques(): void
    {
        self::assertSame([1250.5, 12, -3.0], Series::create('CA', 'Vente', ['1250.50', '12', '-3.00'])->values);
    }

    public function testIgnoreLesClesEtGardeLOrdre(): void
    {
        self::assertSame([3, 1, 2], Series::create('CA', 'Vente', [5 => 3, 'a' => 1, 2 => 2])->values);
    }

    #[DataProvider('valeursRefusees')]
    public function testRefuseUneValeurInvalide(mixed $value, string $received): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('Chart "CA", series "Vente": value #2 must be a finite number or null, '.$received.' given.');

        Series::create('CA', 'Vente', [70, $value]);
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function valeursRefusees(): iterable
    {
        yield 'NAN' => [\NAN, 'NAN'];
        yield 'INF' => [\INF, 'INF'];
        yield 'moins INF' => [-\INF, '-INF'];
        yield 'chaîne trop grande' => ['1e999', '\'1e999\''];
        yield 'texte' => ['douze', '\'douze\''];
        yield 'virgule décimale' => ['12,5', '\'12,5\''];
        yield 'chaîne vide' => ['', '\'\''];
        yield 'booléen' => [true, 'true'];
        yield 'tableau' => [[1], 'array'];
        yield 'objet' => [new \stdClass(), 'stdClass'];
    }

    public function testRefuseUnNomVide(): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('Chart "CA": a series name cannot be empty.');

        Series::create('CA', '  ', [70]);
    }

    public function testEstVideSansValeurConnue(): void
    {
        self::assertTrue(Series::create('CA', 'Vente', [])->isEmpty());
        self::assertTrue(Series::create('CA', 'Vente', [null, null])->isEmpty());
        self::assertFalse(Series::create('CA', 'Vente', [null, 0])->isEmpty());
    }
}
