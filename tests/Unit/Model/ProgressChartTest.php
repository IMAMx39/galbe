<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Model;

use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\InvalidChartException;
use PHPUnit\Framework\TestCase;

final class ProgressChartTest extends TestCase
{
    public function testLesNombresEnTexteSontConvertis(): void
    {
        $chart = Chart::progress('Objectif', '695.50', '750');

        self::assertSame(695.5, $chart->value);
        self::assertSame(750, $chart->target);
    }

    public function testUnTexteNonNumeriqueEstRefuse(): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('Chart "Objectif": the value and the target must be finite numbers.');

        Chart::progress('Objectif', '695 €', 750);
    }
}
