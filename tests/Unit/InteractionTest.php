<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit;

use Imamx95\Galbe\ChartRenderer;
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Render\Canvas;
use Imamx95\Galbe\Render\HtmlRenderer;
use Imamx95\Galbe\Render\RenderOptions;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the server gives to public/galbe.js, and the weight of that script.
 */
#[CoversClass(Canvas::class)]
final class InteractionTest extends TestCase
{
    public function testLeScriptPeseMoinsDe5Ko(): void
    {
        $script = file_get_contents(\dirname(__DIR__, 2).'/public/galbe.js');
        self::assertIsString($script);

        $compressed = gzencode($script, 9);
        self::assertIsString($compressed);
        self::assertLessThan(5000, \strlen($compressed));
    }

    #[DataProvider('graphiques')]
    public function testZoneDuGraphique(string $kind, ChartInterface $chart): void
    {
        $html = self::html($chart);

        self::assertSame(1, preg_match_all('/ data-galbe="'.$kind.'( [\d.]+){4}"/', $html));
        self::assertStringContainsString('<table', $html, 'Le script lit ses textes dans le tableau.');
        self::assertStringNotContainsString('tabindex', $html, 'Sans le script, le graphique ne doit pas arrêter la touche Tab.');
    }

    #[DataProvider('graphiques')]
    public function testRienDansLExport(string $kind, ChartInterface $chart): void
    {
        foreach ([false, true] as $print) {
            $svg = (new ChartRenderer(new SvgRenderer(Theme::Brand)))->toSvg($chart, new RenderOptions(print: $print));

            self::assertStringNotContainsString('data-galbe', $svg, $kind);
        }
    }

    /**
     * @return iterable<string, array{string, ChartInterface}>
     */
    public static function graphiques(): iterable
    {
        yield 'barres' => ['columns', Chart::bar('CA')->labels(['A', 'B'])->series('X', [1, 2])];
        yield 'barres empilées' => ['columns', Chart::bar('CA')->labels(['A', 'B'])->series('X', [1, 2])->series('Y', [1, 2])->stacked()];
        yield 'barres horizontales' => ['rows', Chart::horizontalBar('CA')->labels(['A', 'B'])->series('X', [1, 2])];
        yield 'courbe' => ['line', Chart::line('CA')->labels(['A', 'B'])->series('X', [1, 2])];
        yield 'donut' => ['donut', Chart::donut('CA')->labels(['A', 'B'])->series('X', [1, 2])];
    }

    public function testPasDeZoneSansTableau(): void
    {
        foreach ([Chart::sparkline('CA', [1, 2]), Chart::progress('CA', 1, 2), Chart::bar('CA')] as $chart) {
            self::assertStringNotContainsString('data-galbe', self::html($chart));
        }
    }

    public function testChaquePartDuDonutDesigneSesLignes(): void
    {
        $small = self::html(Chart::donut('CA')->labels(['A', 'B', 'C'])->series('X', [80, 0, 70]));
        $grouped = self::html(Chart::donut('CA')
            ->labels(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'])
            ->series('X', [80, 0, 70, 60, 50, 40, 5, 4]));

        self::assertSame(['0', '2'], self::rows($small), 'Une part nulle n\'est pas dessinée.');
        self::assertStringNotContainsString('data-galbe-name', $small);
        self::assertSame(['0', '2', '3', '4', '5', '1 6 7'], self::rows($grouped));
        self::assertSame(1, substr_count($grouped, 'data-galbe-name="'), 'Seule la part « Autres » a besoin d\'un nom.');
    }

    /**
     * @return list<string>
     */
    private static function rows(string $html): array
    {
        preg_match_all('/data-galbe-rows="([^"]*)"/', $html, $matches);

        return $matches[1];
    }

    private static function html(ChartInterface $chart): string
    {
        return (new HtmlRenderer(new SvgRenderer(Theme::Brand)))->render($chart);
    }
}
