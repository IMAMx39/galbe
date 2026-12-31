<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Scale;

use Imamx95\Galbe\Scale\CategoryScale;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CategoryScale::class)]
final class CategoryScaleTest extends TestCase
{
    private const DELTA = 1e-9;

    public function testRepartitLesBandes(): void
    {
        // 100 px slots with 20 px left empty: 10 px on each side.
        $scale = new CategoryScale(4, 40, 440, 0.2);

        self::assertEqualsWithDelta(80, $scale->bandWidth, self::DELTA);
        self::assertEqualsWithDelta(50, $scale->position(0), self::DELTA);
        self::assertEqualsWithDelta(90, $scale->center(0), self::DELTA);
        self::assertEqualsWithDelta(350, $scale->position(3), self::DELTA);
        self::assertEqualsWithDelta(390, $scale->center(3), self::DELTA);
    }

    public function testBandesContiguesSansEspacement(): void
    {
        $scale = new CategoryScale(3, 0, 300);

        self::assertEqualsWithDelta(0, $scale->position(0), self::DELTA);
        self::assertEqualsWithDelta($scale->position(0) + $scale->bandWidth, $scale->position(1), self::DELTA);
        self::assertEqualsWithDelta(300, $scale->position(2) + $scale->bandWidth, self::DELTA);
    }

    public function testUneSeuleCategorieEstCentree(): void
    {
        $scale = new CategoryScale(1, 40, 240, 0.5);

        self::assertEqualsWithDelta(140, $scale->center(0), self::DELTA);
        self::assertEqualsWithDelta(100, $scale->bandWidth, self::DELTA);
    }

    public function testDiviseUneBandePourDesBarresGroupees(): void
    {
        $scale = new CategoryScale(4, 40, 440, 0.2);
        $group = $scale->subdivide(1, 2);

        self::assertSame(2, $group->count);
        self::assertEqualsWithDelta(40, $group->bandWidth, self::DELTA);
        self::assertEqualsWithDelta($scale->position(1), $group->position(0), self::DELTA);
        self::assertEqualsWithDelta($scale->position(1) + $scale->bandWidth, $group->position(1) + $group->bandWidth, self::DELTA);
    }

    public function testDiviseUneBandeAvecEspacement(): void
    {
        $group = (new CategoryScale(1, 0, 100))->subdivide(0, 2, 0.1);

        self::assertEqualsWithDelta(45, $group->bandWidth, self::DELTA);
        self::assertEqualsWithDelta(2.5, $group->position(0), self::DELTA);
    }

    public function testResteDansLaZoneAvecBeaucoupDeCategories(): void
    {
        $scale = new CategoryScale(1000, 40, 440, 0.2);

        self::assertGreaterThan(40, $scale->position(0));
        self::assertLessThan(440, $scale->position(999) + $scale->bandWidth);
    }

    #[DataProvider('indexHorsLimites')]
    public function testRefuseUnIndexHorsLimites(int $index): void
    {
        $scale = new CategoryScale(3, 0, 300);

        $this->expectException(\OutOfRangeException::class);

        $scale->position($index);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function indexHorsLimites(): iterable
    {
        yield 'négatif' => [-1];
        yield 'trop grand' => [3];
    }

    #[DataProvider('parametresInvalides')]
    public function testRefuseDesParametresInvalides(int $count, float $end, float $gap): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new CategoryScale($count, 0, $end, $gap);
    }

    /**
     * @return iterable<string, array{int, float, float}>
     */
    public static function parametresInvalides(): iterable
    {
        yield 'aucune catégorie' => [0, 100, 0];
        yield 'zone nulle' => [2, 0, 0];
        yield 'zone inversée' => [2, -100, 0];
        yield 'espacement négatif' => [2, 100, -0.1];
        yield 'espacement total' => [2, 100, 1];
        yield 'espacement NAN' => [2, 100, \NAN];
    }
}
