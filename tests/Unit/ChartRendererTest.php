<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit;

use Imamx95\Galbe\ChartRenderer;
use Imamx95\Galbe\MessagesFactory;
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Render\RenderOptions;
use Imamx95\Galbe\Render\Size;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ChartRenderer::class)]
#[CoversClass(MessagesFactory::class)]
#[CoversClass(RenderOptions::class)]
final class ChartRendererTest extends TestCase
{
    #[DataProvider('graphiques')]
    public function testSvgAutonome(ChartInterface $chart): void
    {
        foreach (Theme::cases() as $theme) {
            foreach ([false, true] as $dark) {
                $svg = (new ChartRenderer(new SvgRenderer($theme)))->toSvg($chart, new RenderOptions(dark: $dark));

                self::assertTrue((new \DOMDocument())->loadXML($svg));
                self::assertDoesNotMatchRegularExpression('/var\(|light-dark|class=|style|<pattern|inherit|href|url\(/', $svg);
                self::assertMatchesRegularExpression('/^<svg [^>]*width="\d+" height="[\d.]+"/', $svg);
            }
        }
    }

    /**
     * @return iterable<string, array{ChartInterface}>
     */
    public static function graphiques(): iterable
    {
        yield 'barres' => [Chart::bar('CA')->labels(['A', 'B'])->series('X', [1, 2])->series('Y', [1, 2])->highlight(1)];
        yield 'barres empilées' => [Chart::bar('CA')->labels(['A', 'B'])->series('X', [1, 2])->series('Y', [1, 2])->stacked()];
        yield 'barres horizontales' => [Chart::horizontalBar('CA')->labels(['A', 'B'])->series('X', [1, 2])];
        yield 'courbe' => [Chart::line('CA')->labels(['A', 'B'])->series('X', [1, 2])->compareTo('Y', [1, 2])->area()];
        yield 'donut' => [Chart::donut('CA')->labels(['A', 'B'])->series('X', [1, 2])];
        yield 'sparkline' => [Chart::sparkline('CA', [1, 2])];
        yield 'progression' => [Chart::progress('CA', 1, 2)];
        yield 'état vide' => [Chart::bar('CA')];
    }

    public function testVersionSombreEtTaille(): void
    {
        $svg = (new ChartRenderer(new SvgRenderer(Theme::Brand)))->toSvg(Chart::bar('CA'), new RenderOptions(Size::Compact, dark: true));

        self::assertStringContainsString('width="320" height="200"', $svg);
        self::assertStringContainsString('fill="#0F1C2E"', $svg);
    }

    public function testTexteLisibleParLesMoteursPdf(): void
    {
        $locale = \Locale::getDefault();
        \Locale::setDefault('fr_FR');
        try {
            $chart = Chart::progress('CA', 1234567, 2000000);
            $svg = (new ChartRenderer(new SvgRenderer(Theme::Brand)))->toSvg($chart);
            $editorial = (new ChartRenderer(new SvgRenderer(Theme::Editorial)))->toSvg($chart);
        } finally {
            \Locale::setDefault($locale);
        }

        self::assertStringContainsString("1\u{A0}234\u{A0}567", $svg, 'Dompdf n\'a pas l\'espace fine dans ses polices.');
        self::assertStringContainsString('font-family="Helvetica, Arial, sans-serif"', $svg);
        self::assertStringContainsString('font-family="Georgia, ', $editorial);
    }

    public function testDataUri(): void
    {
        $renderer = new ChartRenderer(new SvgRenderer(Theme::Brand));
        $chart = Chart::bar('Été & <b>');
        $uri = $renderer->toDataUri($chart);

        self::assertStringStartsWith('data:image/svg+xml;base64,', $uri);
        self::assertSame($renderer->toSvg($chart), base64_decode(substr($uri, 26), true));
    }
}
