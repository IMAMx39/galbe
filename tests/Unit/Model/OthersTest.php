<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Model;

use Imamx95\Galbe\Model\Others;
use Imamx95\Galbe\Model\Series;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Others::class)]
#[CoversClass(Series::class)]
final class OthersTest extends TestCase
{
    public function testNeRegroupeRienJusquALaLimite(): void
    {
        self::assertSame([[0, 1, 2], []], Others::split([1, 2, 3], 3));
        self::assertSame([[], []], Others::split([], 3));
    }

    public function testGardeLesPlusGrandesDansLOrdre(): void
    {
        self::assertSame([[1, 3], [0, 2]], Others::split([1, 9, 2, 5], 3));
    }

    public function testEgaliteGardeLesPremieres(): void
    {
        self::assertSame([[0, 1], [2, 3]], Others::split([5, 5, 5, 5], 3));
    }

    public function testSommeDeSeries(): void
    {
        $sum = Series::sum('Autres', [
            Series::create('CA', 'A', [1, null, null]),
            Series::create('CA', 'B', [2, 3, null]),
        ]);

        self::assertSame([3, 3, null], $sum->values);
        self::assertSame('Autres', $sum->name);
    }
}
