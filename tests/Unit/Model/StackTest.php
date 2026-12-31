<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Model;

use Imamx95\Galbe\Model\Series;
use Imamx95\Galbe\Model\Stack;
use Imamx95\Galbe\Model\StackSegment;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Stack::class)]
#[CoversClass(StackSegment::class)]
final class StackTest extends TestCase
{
    public function testPositifsAuDessusEtNegatifsEnDessous(): void
    {
        $stack = self::stack(5, -2, 3, -4);

        self::assertEquals([
            new StackSegment(0, 5, false),
            new StackSegment(0, -2, false),
            new StackSegment(5, 8, true),
            new StackSegment(-2, -6, true),
        ], $stack->segments);
        self::assertSame([8.0, -6.0, 2.0, false], [$stack->top, $stack->bottom, $stack->total, $stack->partial]);
    }

    public function testValeurManquanteDonneUnTotalPartiel(): void
    {
        $stack = self::stack(5, null);

        self::assertNull($stack->segments[1]);
        self::assertSame(5.0, $stack->total);
        self::assertTrue($stack->partial);
    }

    public function testZeroNEstPasUneValeurManquante(): void
    {
        $stack = self::stack(5, 0);

        self::assertNull($stack->segments[1]);
        self::assertFalse($stack->partial);
        self::assertTrue($stack->segments[0]?->outer);
    }

    public function testPasDeTotalSansValeurConnue(): void
    {
        self::assertNull(self::stack(null, null)->total);
        self::assertFalse(self::stack(null, null)->partial);
        self::assertSame([], Stack::fromSeries([]));
    }

    private static function stack(int|float|null ...$values): Stack
    {
        $series = [];
        foreach (array_values($values) as $index => $value) {
            $series[] = Series::create('CA', 'S'.$index, [$value]);
        }

        return Stack::fromSeries($series)[0];
    }
}
