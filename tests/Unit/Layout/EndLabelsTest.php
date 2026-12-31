<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Layout;

use Imamx95\Galbe\Layout\EndLabels;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(EndLabels::class)]
final class EndLabelsTest extends TestCase
{
    public function testNeDeplacePasDesEtiquettesEloignees(): void
    {
        self::assertEquals([0 => 80.0, 1 => 20.0], EndLabels::spread([80.0, 20.0], 0, 100, 15));
    }

    public function testEcarteLesEtiquettesProchesDansLaZone(): void
    {
        $spread = EndLabels::spread([99.0, 100.0, 98.0], 0, 100, 15);

        self::assertNotNull($spread);
        self::assertEquals([0 => 85.0, 1 => 100.0, 2 => 70.0], $spread);
    }

    public function testRenonceQuandLaPlaceManque(): void
    {
        self::assertNull(EndLabels::spread([1.0, 2.0, 3.0], 0, 20, 15));
    }
}
