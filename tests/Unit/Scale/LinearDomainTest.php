<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Scale;

use Imamx95\Galbe\Scale\LinearDomain;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(LinearDomain::class)]
final class LinearDomainTest extends TestCase
{
    /**
     * @param list<int|float|null> $values
     * @param list<float>          $ticks
     */
    #[DataProvider('graduations')]
    public function testGraduationsRondes(array $values, array $ticks): void
    {
        $domain = LinearDomain::fromValues($values);

        self::assertSame($ticks, $domain->ticks);
        self::assertSame($ticks[0], $domain->min);
        self::assertSame($ticks[\count($ticks) - 1], $domain->max);
    }

    /**
     * @return iterable<string, array{list<int|float|null>, list<float>}>
     */
    public static function graduations(): iterable
    {
        yield 'positives' => [[70, 84, 86, 110], [0.0, 50.0, 100.0, 150.0]];
        yield 'maximum déjà rond' => [[100], [0.0, 20.0, 40.0, 60.0, 80.0, 100.0]];
        yield 'négatives' => [[-3, -12], [-15.0, -10.0, -5.0, 0.0]];
        yield 'positives et négatives' => [[-30, 80], [-50.0, 0.0, 50.0, 100.0]];
        yield 'décimales sans erreur d\'arrondi' => [[0.5], [0.0, 0.1, 0.2, 0.3, 0.4, 0.5]];
        yield 'dépassement dû à l\'arrondi' => [[0.1 + 0.2, 0.5 + 1e-16], [0.0, 0.1, 0.2, 0.3, 0.4, 0.5]];
        yield 'grandes' => [[4_200_000], [0.0, 1e6, 2e6, 3e6, 4e6, 5e6]];
        yield 'manquantes ignorées' => [[null, 5, null], [0.0, 1.0, 2.0, 3.0, 4.0, 5.0]];
        yield 'toutes égales' => [[50, 50, 50], [0.0, 10.0, 20.0, 30.0, 40.0, 50.0]];
        yield 'toutes nulles' => [[0, 0], [0.0, 0.2, 0.4, 0.6, 0.8, 1.0]];
        yield 'aucune valeur' => [[], [0.0, 0.2, 0.4, 0.6, 0.8, 1.0]];
        yield 'infimes' => [[1e-310], [0.0, 0.2, 0.4, 0.6, 0.8, 1.0]];
    }

    public function testBaseDifferenteDeZero(): void
    {
        self::assertSame([40.0, 45.0, 50.0, 55.0, 60.0], LinearDomain::fromValues([42, 58], 40)->ticks);
    }

    #[DataProvider('basesSansEcart')]
    public function testValeursEgalesALaBase(int|float $base): void
    {
        $domain = LinearDomain::fromValues([$base, $base], $base);

        self::assertGreaterThan($domain->min, $domain->max);
        self::assertLessThanOrEqual($base, $domain->min);
        self::assertGreaterThanOrEqual($base, $domain->max);
    }

    /**
     * @return iterable<string, array{int|float}>
     */
    public static function basesSansEcart(): iterable
    {
        yield 'positive' => [40];
        yield 'négative' => [-40];
        yield 'très grande' => [1e18];
    }

    public function testEcartInfimeAutourDUneGrandeBase(): void
    {
        $domain = LinearDomain::fromValues([1e16 + 2], 1e16);

        self::assertGreaterThan($domain->min, $domain->max);
        self::assertSame($domain->ticks, array_values(array_unique($domain->ticks)));
    }

    /**
     * @param list<float> $values
     */
    #[DataProvider('ecartsTropGrands')]
    public function testRefuseUnEcartNonRepresentable(array $values): void
    {
        $this->expectException(\RangeException::class);

        LinearDomain::fromValues($values);
    }

    /**
     * @return iterable<string, array{list<float>}>
     */
    public static function ecartsTropGrands(): iterable
    {
        yield 'écart' => [[-1.5e308, 1.5e308]];
        yield 'arrondi de la borne' => [[\PHP_FLOAT_MAX]];
    }

    public function testToujoursTroisASixGraduationsRondes(): void
    {
        mt_srand(102);

        for ($i = 0; $i < 5000; ++$i) {
            $values = [];
            for ($j = 0; $j < 3; ++$j) {
                $values[] = mt_rand(-1000, 1000) / 7 * 10.0 ** mt_rand(-8, 12);
            }
            $domain = LinearDomain::fromValues($values);
            $context = 'Valeurs : '.implode(', ', $values);
            $step = $domain->ticks[1] - $domain->ticks[0];

            self::assertGreaterThanOrEqual(3, \count($domain->ticks), $context);
            self::assertLessThanOrEqual(6, \count($domain->ticks), $context);
            self::assertContains(0.0, $domain->ticks, $context);
            self::assertLessThanOrEqual(min($values) + $step * 1e-6, $domain->min, $context);
            self::assertGreaterThanOrEqual(max($values) - $step * 1e-6, $domain->max, $context);
            self::assertMatchesRegularExpression('/^[125]\.0+e/', \sprintf('%.6e', $step), $context);
        }
    }
}
