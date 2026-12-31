<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Theme;

use Imamx95\Galbe\Theme\Theme;
use Imamx95\Galbe\Theme\ThemeDefinition;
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

    public function testLaVersionSombreGardeLesFormes(): void
    {
        foreach (Theme::cases() as $theme) {
            $colors = ['background' => 0, 'text' => 0, 'mutedText' => 0, 'grid' => 0, 'baseline' => 0, 'series' => 0, 'dark' => 0];

            self::assertSame(array_diff_key(get_object_vars($theme->definition()), $colors), array_diff_key(get_object_vars($theme->definition()->darkVersion()), $colors));
            self::assertEmpty(array_intersect($theme->definition()->series, $theme->definition()->darkVersion()->series));
        }
    }

    #[DataProvider('definitions')]
    public function testCouleursLisibles(ThemeDefinition $definition): void
    {
        self::assertGreaterThanOrEqual(4.5, ColorDistance::contrast($definition->text, $definition->background));
        self::assertGreaterThanOrEqual(4.5, ColorDistance::contrast($definition->mutedText, $definition->background));
        self::assertGreaterThanOrEqual(3.0, ColorDistance::contrast($definition->baseline, $definition->background));
        foreach ($definition->series as $color) {
            self::assertGreaterThanOrEqual(3.0, ColorDistance::contrast($color, $definition->background), $color);
        }
    }

    #[DataProvider('definitions')]
    public function testSeriesDistinguablesMemeAvecUnDaltonisme(ThemeDefinition $definition): void
    {
        self::assertCount(6, $definition->series);
        foreach ($definition->series as $index => $first) {
            foreach (\array_slice($definition->series, $index + 1) as $second) {
                $pair = $first.' et '.$second;
                self::assertGreaterThanOrEqual(15.0, ColorDistance::between($first, $second), $pair);
                self::assertGreaterThanOrEqual(8.0, ColorDistance::between($first, $second, 'protan'), $pair);
                self::assertGreaterThanOrEqual(8.0, ColorDistance::between($first, $second, 'deutan'), $pair);
            }
        }
    }

    /**
     * @return iterable<string, array{ThemeDefinition}>
     */
    public static function definitions(): iterable
    {
        foreach (Theme::cases() as $theme) {
            yield $theme->value => [$theme->definition()];
            yield $theme->value.' sombre' => [$theme->definition()->darkVersion()];
        }
    }
}
