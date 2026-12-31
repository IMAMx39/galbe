<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Layout;

use Imamx95\Galbe\Layout\TextMeasurer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(TextMeasurer::class)]
final class TextMeasurerTest extends TestCase
{
    public function testLargeurProportionnelleALaTaille(): void
    {
        self::assertEqualsWithDelta(2 * TextMeasurer::width('Janvier', 12), TextMeasurer::width('Janvier', 24), 1e-9);
        self::assertSame(0.0, TextMeasurer::width('', 12));
    }

    public function testTientCompteDesCaracteres(): void
    {
        self::assertGreaterThan(TextMeasurer::width('iiii', 12), TextMeasurer::width('MMMM', 12));
        self::assertSame(TextMeasurer::width('é', 12), TextMeasurer::width("e\u{0301}", 12));
    }

    public function testNeTronquePasUnTexteQuiTient(): void
    {
        self::assertSame('Janvier', TextMeasurer::truncate('Janvier', 200, 12));
    }

    #[DataProvider('textesLongs')]
    public function testTronqueSansDepasser(string $text): void
    {
        $truncated = TextMeasurer::truncate($text, 80, 12);

        self::assertStringEndsWith('…', $truncated);
        $kept = mb_substr($truncated, 0, -1);
        self::assertNotSame('', $kept);
        self::assertTrue(str_starts_with($text, $kept));
        self::assertLessThanOrEqual(80, TextMeasurer::width($truncated, 12));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function textesLongs(): iterable
    {
        yield 'latin' => ['Développement commercial international'];
        yield 'japonais' => ['売上高の推移と予測の比較'];
        yield 'majuscules' => ['RESSOURCES HUMAINES'];
    }

    public function testNeCoupePasUnEmojiCompose(): void
    {
        $family = '👨‍👩‍👧';

        self::assertMatchesRegularExpression('/^(?:'.$family.')*…$/u', TextMeasurer::truncate(str_repeat($family, 10), 100, 12));
    }

    public function testAccepteUnTexteMalEncode(): void
    {
        self::assertGreaterThan(0, TextMeasurer::width("Caf\xE9", 12));
        self::assertStringEndsWith('…', TextMeasurer::truncate(str_repeat("\xE9", 50), 60, 12));
    }
}
