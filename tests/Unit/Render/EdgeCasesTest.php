<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\DonutChart;
use Imamx95\Galbe\Model\HorizontalBarChart;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Model\LineChart;
use Imamx95\Galbe\Model\SparklineChart;
use Imamx95\Galbe\Render\HtmlRenderer;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Edge cases of the specification (§10), for every type of chart.
 */
#[CoversNothing]
final class EdgeCasesTest extends SvgTestCase
{
    private const INJECTION = '<script>alert("1")</script>&\'';

    #[DataProvider('types')]
    public function testAucuneDonnee(string $type): void
    {
        foreach ([[], [null, null]] as $values) {
            self::assertStringContainsString('>No data</text>', self::svg(self::create($type, $values, 'CA')));
            self::assertStringContainsString('>Rien</text>', self::svg(self::create($type, $values, 'CA')->emptyMessage('Rien')));
        }
    }

    #[DataProvider('types')]
    public function testUneSeuleValeurOuDesValeursEgales(string $type): void
    {
        foreach ([[5], [5, 5, 5], [0], [0, 0, 0]] as $values) {
            self::assertCanBeDrawn(self::create($type, $values, 'CA'));
        }
    }

    #[DataProvider('types')]
    public function testValeurManquanteOuNegative(string $type): void
    {
        foreach ([[1, null, 3], [1, -2, 3]] as $values) {
            if ('donut' === $type) {
                try {
                    self::svg(self::create($type, $values, 'CA'));
                    self::fail('Une exception était attendue.');
                } catch (InvalidChartException $exception) {
                    self::assertStringContainsString('value #2', $exception->getMessage());
                }
            } else {
                self::assertCanBeDrawn(self::create($type, $values, 'CA'));
            }
        }
    }

    #[DataProvider('types')]
    public function testEchappeLesTextes(string $type): void
    {
        $chart = self::create($type, [1, 2], self::INJECTION);

        self::assertCanBeDrawn($chart);
        self::assertSafe((new HtmlRenderer(new SvgRenderer(Theme::Brand)))->render($chart, tableVisible: true));
    }

    public function testProgression(): void
    {
        foreach ([[0, 1], [5, 5], [-5, 5], [10, 5]] as [$value, $target]) {
            self::assertCanBeDrawn(Chart::progress('CA', $value, $target));
        }
        $chart = Chart::progress(self::INJECTION, 1, 2)->description(self::INJECTION);
        self::assertSafe((new HtmlRenderer(new SvgRenderer(Theme::Brand)))->render($chart, tableVisible: true));
    }

    #[DataProvider('types')]
    public function testLongueursDifferentes(string $type): void
    {
        if ('sparkline' === $type) {
            self::expectNotToPerformAssertions();

            return;
        }

        $this->expectException(InvalidChartException::class);
        self::svg(self::create($type, [1, 2], 'CA', ['A']));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function types(): iterable
    {
        foreach (['courbe', 'courbe avec aire', 'barres', 'barres empilées', 'barres horizontales', 'donut', 'sparkline'] as $type) {
            yield $type => [$type];
        }
    }

    /**
     * @param list<int|float|null> $values
     * @param list<string>|null    $labels null gives one label per value
     */
    private static function create(string $type, array $values, string $text, ?array $labels = null): LineChart|BarChart|HorizontalBarChart|DonutChart|SparklineChart
    {
        $labels ??= array_map(static fn (int $index): string => $text.$index, array_keys($values));

        return match ($type) {
            'courbe' => Chart::line($text)->labels($labels)->series($text, $values),
            'courbe avec aire' => Chart::line($text)->labels($labels)->series($text, $values)->area()->smooth(),
            'barres' => Chart::bar($text)->labels($labels)->series($text, $values),
            'barres empilées' => Chart::bar($text)->labels($labels)->series($text, $values)->series($text.'2', $values)->stacked(),
            'barres horizontales' => Chart::horizontalBar($text)->labels($labels)->series($text, $values),
            'donut' => Chart::donut($text)->labels($labels)->series($text, $values)->centerLabel($text),
            'sparkline' => Chart::sparkline($text, $values),
            default => throw new \LogicException($type),
        };
    }

    private static function assertSafe(string $html): void
    {
        self::assertStringNotContainsString('<script', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }
}
