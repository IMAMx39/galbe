<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Model;

use Imamx95\Galbe\Model\DateFormat;
use Imamx95\Galbe\Model\Format;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Model\NumberFormat;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Format::class)]
#[CoversClass(NumberFormat::class)]
#[CoversClass(DateFormat::class)]
final class FormatTest extends TestCase
{
    private string $locale;

    protected function setUp(): void
    {
        $this->locale = \Locale::getDefault();
        \Locale::setDefault('fr_FR');
    }

    protected function tearDown(): void
    {
        \Locale::setDefault($this->locale);
    }

    #[DataProvider('valeurs')]
    public function testFormateUneValeur(NumberFormat $format, int|float $value, string $french, string $english): void
    {
        self::assertSame($french, self::plainSpaces($format->format($value)));

        \Locale::setDefault('en_US');
        self::assertSame($english, self::plainSpaces($format->format($value)));
    }

    /**
     * @return iterable<string, array{NumberFormat, int|float, string, string}>
     */
    public static function valeurs(): iterable
    {
        yield 'entier' => [Format::number(), 1250, '1 250', '1,250'];
        yield 'deux décimales au plus' => [Format::number(), 2.345, '2,35', '2.35'];
        yield 'décimales fixes' => [Format::number(1), 2, '2,0', '2.0'];
        yield 'devise' => [Format::currency('EUR'), -1234.5, '-1 234,50 €', '-€1,234.50'];
        yield 'devise sans décimales' => [Format::currency('EUR', 0), 2.5, '3 €', '€3'];
        yield 'milliers compacts' => [Format::currency('EUR', compact: true), 84500, '84,5 k €', '€84.5K'];
        yield 'millions compacts' => [Format::currency('EUR', compact: true), 4_000_000, '4 M €', '€4M'];
        yield 'pourcentage' => [Format::percent(), 0.25, '25 %', '25%'];
        yield 'pourcentage avec décimale' => [Format::percent(1), 0.1234, '12,3 %', '12.3%'];
        yield 'pas de zéro négatif' => [Format::number(0), -0.2, '0', '0'];
    }

    /**
     * @param list<float>  $ticks
     * @param list<string> $expected
     */
    #[DataProvider('graduations')]
    public function testGraduationsToujoursDistinctes(NumberFormat $format, array $ticks, array $expected): void
    {
        self::assertSame($expected, array_map(self::plainSpaces(...), $format->formatTicks($ticks)));
    }

    /**
     * @return iterable<string, array{NumberFormat, list<float>, list<string>}>
     */
    public static function graduations(): iterable
    {
        yield 'entières' => [Format::currency('EUR'), [0.0, 50.0, 100.0], ['0 €', '50 €', '100 €']];
        yield 'plus de décimales que demandé' => [Format::currency('EUR', 0), [0.0, 0.5, 1.0], ['0,0 €', '0,5 €', '1,0 €']];
        yield 'arrondies à des valeurs fausses mais distinctes' => [Format::number(0), [-0.5, 0.0, 0.5], ['-0,5', '0,0', '0,5']];
        yield 'décimales de la devise' => [Format::currency('EUR'), [0.0, 0.2, 0.4], ['0,00 €', '0,20 €', '0,40 €']];
        yield 'très petites' => [Format::number(), [0.0, 0.0005, 0.001], ['0,0000', '0,0005', '0,0010']];
        yield 'compactes' => [Format::currency('EUR', compact: true), [0.0, 500000.0, 1000000.0, 1500000.0], ['0 €', '500 k €', '1 M €', '1,5 M €']];
        yield 'pourcentages' => [Format::percent(), [0.0, 0.005, 0.01], ['0,0 %', '0,5 %', '1,0 %']];
    }

    #[DataProvider('devisesInvalides')]
    public function testRefuseUneDeviseInvalide(string $currency): void
    {
        $this->expectException(InvalidChartException::class);

        Format::currency($currency);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function devisesInvalides(): iterable
    {
        yield 'symbole' => ['€'];
        yield 'minuscules' => ['eur'];
        yield 'retour à la ligne' => ["EUR\n"];
        yield 'injection dans le motif' => ['EUR} {0'];
    }

    #[DataProvider('decimalesInvalides')]
    public function testRefuseUnNombreDeDecimalesInvalide(int $decimals): void
    {
        $this->expectException(InvalidChartException::class);

        Format::number($decimals);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function decimalesInvalides(): iterable
    {
        yield 'négatif' => [-1];
        yield 'trop grand' => [11];
    }

    #[DataProvider('dates')]
    public function testFormateUneDateDansSonFuseau(string $date): void
    {
        self::assertSame('1 févr. 2026 00:30', Format::date('d MMM y HH:mm')->format(new \DateTimeImmutable($date)));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function dates(): iterable
    {
        yield 'UTC abrégé' => ['2026-02-01T00:30:00Z'];
        yield 'décalage' => ['2026-02-01T00:30:00-05:00'];
        yield 'fuseau nommé' => ['2026-02-01 00:30 Europe/Paris'];
    }

    public function testRefuseUnMotifDeDateVide(): void
    {
        $this->expectException(InvalidChartException::class);

        Format::date(' ');
    }

    /**
     * ICU uses several non-breaking spaces, which vary between versions.
     */
    private static function plainSpaces(string $text): string
    {
        return str_replace(["\u{00A0}", "\u{202F}"], ' ', $text);
    }
}
