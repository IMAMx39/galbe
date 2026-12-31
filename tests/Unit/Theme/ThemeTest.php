<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Theme;

use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Theme::class)]
final class ThemeTest extends TestCase
{
    public function testValeursPubliquesStables(): void
    {
        self::assertSame(['brand', 'editorial', 'soft'], array_column(Theme::cases(), 'value'));
    }

    #[DataProvider('themes')]
    public function testDefinitionComplete(Theme $theme): void
    {
        $definition = $theme->definition();

        self::assertCount(6, array_unique($definition->series));
        self::assertGreaterThanOrEqual(4.5, self::contrast($definition->text, $definition->background));
        self::assertGreaterThanOrEqual(4.5, self::contrast($definition->mutedText, $definition->background));
    }

    /**
     * @return iterable<string, array{Theme}>
     */
    public static function themes(): iterable
    {
        foreach (Theme::cases() as $theme) {
            yield $theme->value => [$theme];
        }
    }

    private static function contrast(string $first, string $second): float
    {
        $luminances = [self::luminance($first), self::luminance($second)];

        return (max($luminances) + 0.05) / (min($luminances) + 0.05);
    }

    private static function luminance(string $color): float
    {
        $luminance = 0.0;
        foreach ([1 => 0.2126, 3 => 0.7152, 5 => 0.0722] as $offset => $weight) {
            $channel = hexdec(substr($color, $offset, 2)) / 255;
            $luminance += $weight * ($channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4);
        }

        return $luminance;
    }
}
