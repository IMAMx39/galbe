<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Model\ChartOptions;
use Imamx95\Galbe\Model\Format;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Render\Bar;
use Imamx95\Galbe\Render\Canvas;
use Imamx95\Galbe\Render\GroupedBarDrawing;
use Imamx95\Galbe\Render\Palette;
use Imamx95\Galbe\Render\RenderOptions;
use Imamx95\Galbe\Render\Size;
use Imamx95\Galbe\Render\StackedBarDrawing;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Bar::class)]
#[CoversClass(Canvas::class)]
#[CoversClass(GroupedBarDrawing::class)]
#[CoversClass(StackedBarDrawing::class)]
#[CoversClass(Palette::class)]
#[CoversClass(RenderOptions::class)]
#[CoversClass(Size::class)]
#[CoversClass(SvgRenderer::class)]
final class BarDrawingTest extends TestCase
{
    private string $locale;

    protected function setUp(): void
    {
        $this->locale = \Locale::getDefault();
        \Locale::setDefault('en_US');
    }

    protected function tearDown(): void
    {
        \Locale::setDefault($this->locale);
    }

    /**
     * To update the files: UPDATE_SNAPSHOTS=1 composer test.
     */
    #[DataProvider('snapshots')]
    public function testSnapshot(string $name, BarChart $chart): void
    {
        $file = __DIR__.'/snapshots/'.$name.'.svg';
        $svg = str_replace('><', ">\n<", self::svg($chart))."\n";
        if (false !== getenv('UPDATE_SNAPSHOTS')) {
            file_put_contents($file, $svg);
        }

        self::assertStringEqualsFile($file, $svg);
    }

    /**
     * @return iterable<string, array{string, BarChart}>
     */
    public static function snapshots(): iterable
    {
        foreach (Theme::cases() as $theme) {
            $simple = Chart::bar('Résultat')
                ->labels(['T1', 'T2', 'T3', 'T4'])
                ->series('Résultat', [12000, -8000, null, 25000])
                ->format(Format::currency('EUR', compact: true))
                ->theme($theme);
            $grouped = Chart::bar('Chiffre d\'affaires')
                ->labels(['T1', 'T2'])
                ->series('Vente', [70, 84])
                ->series('Service', [40, 50])
                ->theme($theme);

            $stacked = Chart::bar('Flux')
                ->labels(['T1', 'T2', 'T3'])
                ->series('Entrées', [70, 84, null])
                ->series('Sorties', [-40, -50, -10])
                ->series('Divers', [10, null, 0])
                ->stacked()
                ->theme($theme);

            foreach (['simple' => $simple, 'grouped' => $grouped, 'stacked' => $stacked] as $type => $chart) {
                $name = 'bar-'.$type.'-'.$theme->value;
                yield $name => [$name, $chart];
            }
        }
    }

    public function testUneValeurManquanteNAPasDeBarreNiDeTexte(): void
    {
        $xpath = self::xpath(self::svg(Chart::bar('CA')->labels(['T1', 'T2', 'T3'])->series('Vente', [70, null, 0])));

        self::assertCount(1, self::all($xpath, '//s:path'));
        self::assertSame(['70', '0'], self::texts($xpath, '//s:g[4]/s:text'), 'Zéro garde sa valeur, null n\'en a pas.');
    }

    public function testUneBarreNegativeDescendSousLaLigneDeZero(): void
    {
        $xpath = self::xpath(self::svg(Chart::bar('CA')->labels(['T1', 'T2'])->series('Vente', [10, -10])->theme(Theme::Editorial)));

        $zero = (float) self::all($xpath, '//s:line')[0]->getAttribute('y1');
        [$positive, $negative] = array_map(
            static fn (\DOMElement $path): float => 1 === preg_match('/V([\d.]+)/', $path->getAttribute('d'), $match) ? (float) $match[1] : 0.0,
            self::all($xpath, '//s:path'),
        );
        self::assertLessThan($zero, $positive);
        self::assertGreaterThan($zero, $negative);
    }

    public function testEmpileLesValeursEtAfficheLeTotal(): void
    {
        $chart = Chart::bar('CA')->labels(['T1', 'T2', 'T3'])->series('Vente', [70, 50, null])->series('Service', [40, null, null])->stacked();
        $xpath = self::xpath(self::svg($chart));

        self::assertSame(['110', 'Partial total: some values are missing50*'], self::texts($xpath, '//s:g[4]/s:text'));

        preg_match('/^M[\d.]+ ([\d.]+)V([\d.]+)/', self::all($xpath, '//s:path')[0]->getAttribute('d'), $first);
        preg_match('/^M[\d.]+ ([\d.]+)/', self::all($xpath, '//s:path')[2]->getAttribute('d'), $second);
        self::assertSame($first[2] ?? null, $second[1] ?? null, 'Le second segment part du haut du premier.');
    }

    public function testLaLegendeNApparaitQuAvecPlusieursSeries(): void
    {
        $chart = Chart::bar('CA')->labels(['T1'])->series('Vente', [70]);

        self::assertStringNotContainsString('Vente', self::svg($chart));
        self::assertStringContainsString('>Service</text>', self::svg($chart->series('Service', [40])));
    }

    public function testMasqueToutesLesValeursQuandUneSeuleNeTientPas(): void
    {
        $chart = Chart::bar('CA')->labels(range(1, 30))->series('Vente', [...array_fill(0, 29, 1), 123456789]);

        self::assertStringNotContainsString('123,456,789', self::svg($chart));
    }

    #[DataProvider('cartesLimites')]
    public function testDessineLesCasLimites(BarChart $chart): void
    {
        foreach (Size::cases() as $size) {
            $svg = (new SvgRenderer(Theme::Brand))->render($chart, new RenderOptions($size));

            self::xpath($svg);
            self::assertStringNotContainsStringIgnoringCase('nan', $svg);
            self::assertStringNotContainsStringIgnoringCase('inf', $svg);
        }
    }

    /**
     * @return iterable<string, array{BarChart}>
     */
    public static function cartesLimites(): iterable
    {
        yield 'une seule valeur' => [Chart::bar('CA')->labels(['T1'])->series('Vente', [70])];
        yield 'toutes égales' => [Chart::bar('CA')->labels(['T1', 'T2'])->series('Vente', [70, 70])];
        yield 'toutes nulles' => [Chart::bar('CA')->labels(['T1', 'T2'])->series('Vente', [0, 0.0])];
        yield 'toutes négatives' => [Chart::bar('CA')->labels(['T1', 'T2'])->series('Vente', [-1, -70])];
        yield 'mille catégories' => [Chart::bar('CA')->labels(range(1, 1000))->series('Vente', range(1, 1000))];
        yield 'écart énorme' => [Chart::bar('CA')->labels(['T1', 'T2'])->series('Vente', [0.0001, 1e15])];
        yield 'empilées, positives et négatives' => [Chart::bar('CA')->labels(['T1', 'T2'])->series('A', [5, -5])->series('B', [-5, -5])->stacked()];
        yield 'empilées, toutes nulles' => [Chart::bar('CA')->labels(['T1'])->series('A', [0])->series('B', [0])->stacked()];
        yield 'empilées, une seule série' => [Chart::bar('CA')->labels(['T1'])->series('A', [3])->stacked()];
        yield 'une série sans valeur connue' => [Chart::bar('CA')->labels(['T1'])->series('Vente', [70])->series('Service', [null])];
    }

    public function testAucunTexteDeLUtilisateurNEstInterprete(): void
    {
        $attack = '"><script>alert(1)</script><g onload=\'x\'';
        $chart = Chart::bar($attack)->labels([$attack])->series($attack, [1])->series($attack.'2', [2]);
        $xpath = self::xpath(self::svg($chart));

        self::assertCount(0, self::all($xpath, '//s:script'));
        self::assertCount(0, self::all($xpath, '//*[@onload]'));
        self::assertSame($attack, self::all($xpath, '/s:svg')[0]->getAttribute('aria-label'));
    }

    public function testCouleursPersonnalisablesALEcranSeulement(): void
    {
        $chart = Chart::bar('CA')->labels(['T1'])->series('Vente', [70]);
        $renderer = new SvgRenderer(Theme::Brand);

        self::assertStringContainsString('fill="var(--galbe-series-1, #0F2D52)"', $renderer->render($chart));

        $standalone = $renderer->render($chart, cssVariables: false);
        self::assertStringContainsString('fill="#0F2D52"', $standalone);
        self::assertDoesNotMatchRegularExpression('/var\(|class=|style=|<pattern/', $standalone);
    }

    public function testLeThemeDuGraphiqueRemplaceCeluiParDefaut(): void
    {
        $chart = Chart::bar('CA')->labels(['T1'])->series('Vente', [70]);

        self::assertStringContainsString('#0F2D52', self::svg($chart));
        self::assertStringContainsString('#6A4CE2', self::svg($chart->theme(Theme::Soft)));
    }

    public function testVerifieLeGraphique(): void
    {
        $this->expectException(InvalidChartException::class);

        self::svg(Chart::bar('CA')->series('Vente', [70, 84])->labels(['T1']));
    }

    public function testRefuseUnEcartNonRepresentable(): void
    {
        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage('Chart "CA": The range');

        self::svg(Chart::bar('CA')->labels(['T1', 'T2'])->series('Vente', [-1.5e308, 1.5e308]));
    }

    public function testRefuseUnTypeInconnu(): void
    {
        $this->expectException(\LogicException::class);

        $chart = self::createStub(ChartInterface::class);
        $chart->method('options')->willReturn(new ChartOptions('CA'));

        (new SvgRenderer(Theme::Brand))->render($chart);
    }

    private static function svg(BarChart $chart): string
    {
        return (new SvgRenderer(Theme::Brand))->render($chart);
    }

    private static function xpath(string $svg): \DOMXPath
    {
        $document = new \DOMDocument();
        self::assertTrue($document->loadXML($svg));
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('s', 'http://www.w3.org/2000/svg');

        return $xpath;
    }

    /**
     * @return list<\DOMElement>
     */
    private static function all(\DOMXPath $xpath, string $query): array
    {
        $nodes = $xpath->query($query);
        self::assertInstanceOf(\DOMNodeList::class, $nodes);
        $elements = [];
        foreach ($nodes as $node) {
            self::assertInstanceOf(\DOMElement::class, $node);
            $elements[] = $node;
        }

        return $elements;
    }

    /**
     * @return list<string>
     */
    private static function texts(\DOMXPath $xpath, string $query): array
    {
        return array_map(static fn (\DOMElement $element): string => $element->textContent, self::all($xpath, $query));
    }
}
