<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Model;

use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Model\Labels;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Labels::class)]
final class LabelsTest extends TestCase
{
    public function testIgnoreLesClesEtGardeLOrdre(): void
    {
        self::assertSame(['T2', 'T1', 'T1'], Labels::normalize('CA', [4 => 'T2', 'x' => 'T1', 1 => 'T1']));
    }

    public function testNeModifiePasLeTexte(): void
    {
        self::assertSame(['<b>T1</b>', ''], Labels::normalize('CA', ['<b>T1</b>', '']));
    }

    public function testConvertitLesEntiers(): void
    {
        self::assertSame(['2025', '2026', 'Total'], Labels::normalize('CA', [2025, 2026, 'Total']));
    }

    public function testAccepteLesDatesAvecUnFormat(): void
    {
        $date = new \DateTime('2026-01-01');
        $labels = Labels::normalize('CA', [$date, 'Total'], true);
        $date->modify('+1 year');

        self::assertEquals([new \DateTimeImmutable('2026-01-01'), 'Total'], $labels);
    }

    public function testRefuseUneDateSansFormat(): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('Chart "CA": label #1 is a date, pass Format::date()');

        Labels::normalize('CA', [new \DateTimeImmutable('2026-01-01')]);
    }

    public function testRefuseUnAutreType(): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('Chart "CA": label #2 must be a string, an integer or a date, null given.');

        Labels::normalize('CA', ['T1', null]);
    }
}
