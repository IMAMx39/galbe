<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Scale;

use Imamx95\Galbe\Scale\LinearDomain;
use Imamx95\Galbe\Scale\LinearScale;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LinearScale::class)]
final class LinearScaleTest extends TestCase
{
    private const DELTA = 1e-9;

    public function testAxeHorizontal(): void
    {
        $scale = new LinearScale(LinearDomain::fromValues([100]), 40, 240);

        self::assertEqualsWithDelta(40, $scale->position(0), self::DELTA);
        self::assertEqualsWithDelta(140, $scale->position(50), self::DELTA);
        self::assertEqualsWithDelta(240, $scale->position(100), self::DELTA);
    }

    public function testAxeVerticalAvecNegatifs(): void
    {
        // Domain from -50 to 100, with the bottom of the chart at 200 px.
        $scale = new LinearScale(LinearDomain::fromValues([-30, 80]), 200, 50);

        self::assertEqualsWithDelta(200, $scale->position(-50), self::DELTA);
        self::assertEqualsWithDelta(150, $scale->position(0), self::DELTA);
        self::assertEqualsWithDelta(50, $scale->position(100), self::DELTA);
    }

    public function testValeursNullesSurLaLigneDeBase(): void
    {
        $scale = new LinearScale(LinearDomain::fromValues([0, 0]), 200, 50);

        self::assertEqualsWithDelta(200, $scale->position(0), self::DELTA);
    }
}
