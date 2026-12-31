<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Theme;

use Imamx95\Galbe\Theme\ThemeDefinition;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ThemeDefinition::class)]
final class ThemeDefinitionTest extends TestCase
{
    public function testReprendLesCouleursQuandIlEnManque(): void
    {
        $theme = self::theme(series: ['#111111', '#222222']);

        self::assertSame('#222222', $theme->seriesColor(1));
        self::assertSame('#111111', $theme->seriesColor(2));
    }

    #[DataProvider('couleursInvalides')]
    public function testRefuseUneCouleurInvalide(string $color): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('#rrggbb');

        self::theme(series: ['#111111', $color]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function couleursInvalides(): iterable
    {
        yield 'nom' => ['red'];
        yield 'courte' => ['#123'];
        yield 'injection' => ['#111111" onload="x'];
        yield 'retour à la ligne' => ["#111111\n"];
    }

    public function testRefuseUnThemeSansCouleurDeSerie(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::theme(series: []);
    }

    #[DataProvider('formesInvalides')]
    public function testRefuseUneFormeInvalide(float $radius, float $lineWidth, float $thickness): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::theme(['#111111'], $radius, $lineWidth, $thickness);
    }

    /**
     * @return iterable<string, array{float, float, float}>
     */
    public static function formesInvalides(): iterable
    {
        yield 'rayon négatif' => [-1, 2, 0.5];
        yield 'rayon NAN' => [\NAN, 2, 0.5];
        yield 'trait nul' => [0, 0, 0.5];
        yield 'donut sans épaisseur' => [0, 2, 0];
        yield 'donut trop épais' => [0, 2, 1.1];
    }

    /**
     * @param list<string> $series
     */
    private static function theme(array $series, float $barRadius = 0, float $lineWidth = 2, float $donutThickness = 0.5): ThemeDefinition
    {
        return new ThemeDefinition(
            background: '#FFFFFF',
            text: '#000000',
            mutedText: '#555555',
            grid: '#DDDDDD',
            baseline: '#000000',
            series: $series,
            barRadius: $barRadius,
            lineWidth: $lineWidth,
            donutThickness: $donutThickness,
        );
    }
}
