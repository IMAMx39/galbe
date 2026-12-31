<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\Format;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Model\ProgressChart;
use Imamx95\Galbe\Render\HtmlRenderer;
use Imamx95\Galbe\Render\ProgressDrawing;
use Imamx95\Galbe\Render\RenderOptions;
use Imamx95\Galbe\Render\Size;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ProgressChart::class)]
#[CoversClass(ProgressDrawing::class)]
final class ProgressDrawingTest extends SvgTestCase
{
    #[DataProvider('themes')]
    public function testSnapshot(Theme $theme): void
    {
        self::assertMatchesSnapshot('progress-'.$theme->value, Chart::progress('Objectif', 695, 750)->theme($theme));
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

    /**
     * @param float|null $filled share of the track that is filled, null without any filled bar
     */
    #[DataProvider('progressions')]
    public function testRemplitLaBarre(int|float $value, string $percentage, ?float $filled): void
    {
        $xpath = self::xpath(self::svg(Chart::progress('Objectif', $value, 200)));

        self::assertSame($percentage, self::texts($xpath, '//s:text')[0]);
        self::assertSame($value.' / 200', self::texts($xpath, '//s:text')[1]);
        // The first rectangle is the background, the second one the track.
        $bars = self::all($xpath, '//s:rect');
        self::assertCount(null === $filled ? 2 : 3, $bars);
        if (null !== $filled) {
            self::assertEqualsWithDelta($filled, (float) $bars[2]->getAttribute('width') / (float) $bars[1]->getAttribute('width'), 0.001);
        }
    }

    /**
     * @return iterable<string, array{int|float, string, float|null}>
     */
    public static function progressions(): iterable
    {
        yield 'moitié' => [100, '50%', 0.5];
        yield 'atteint' => [200, '100%', 1.0];
        yield 'dépassé' => [300, '150%', 1.0];
        yield 'presque atteint' => [199.99, '99.9%', 1.0];
        yield 'nul' => [0, '0%', null];
        yield 'négatif' => [-20, '-10%', null];
    }

    public function testDecritLaValeurEtLObjectif(): void
    {
        $chart = Chart::progress('Objectif', 695, 750)->format(Format::currency('EUR', 0));
        $renderer = new HtmlRenderer(new SvgRenderer(Theme::Brand));

        $html = $renderer->render($chart);
        self::assertStringContainsString('<desc>€695 / €750 (92.7%)</desc>', $html);
        self::assertStringNotContainsString('<table', $html);

        $html = $renderer->render($chart, tableVisible: true);
        self::assertStringContainsString('<tr><th scope="row">Target</th><td>€750</td></tr>', $html);
        self::assertStringNotContainsString('<thead', $html);
    }

    public function testPasseALaLigneQuandLesNombresSontLongs(): void
    {
        $chart = Chart::progress('Objectif', 123456789.25, 987654321.5)->format(Format::currency('EUR', 6));
        $xpath = self::xpath((new SvgRenderer(Theme::Brand))->render($chart, new RenderOptions(Size::Compact)));
        [$percentage, $detail] = self::all($xpath, '//s:text');

        self::assertGreaterThan((float) $percentage->getAttribute('y'), (float) $detail->getAttribute('y'));
        self::assertSame('€123,456,789.250000 / €987,654,321.500000', $detail->textContent);
    }

    #[DataProvider('invalides')]
    public function testRefuseDesLAppel(int|float $value, int|float $target, string $message): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('Chart "Objectif": '.$message);

        Chart::progress('Objectif', $value, $target);
    }

    /**
     * @return iterable<string, array{int|float, int|float, string}>
     */
    public static function invalides(): iterable
    {
        yield 'objectif nul' => [1, 0, 'the target must be greater than zero, 0 given.'];
        yield 'objectif négatif' => [1, -5.5, 'the target must be greater than zero, -5.5 given.'];
        yield 'valeur infinie' => [\INF, 1, 'the value and the target must be finite numbers.'];
        yield 'objectif non numérique' => [1, \NAN, 'the value and the target must be finite numbers.'];
        yield 'rapport infini' => [1e300, 1e-300, 'the target is too small compared to the value.'];
    }

    public function testDessineLesValeursExtremes(): void
    {
        self::assertCanBeDrawn(Chart::progress('Objectif', 1e300, 1));
        self::assertCanBeDrawn(Chart::progress('Objectif', 1e-300, 1e300));
    }
}
