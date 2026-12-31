<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\Format;
use Imamx95\Galbe\Render\DataTable;
use Imamx95\Galbe\Render\HtmlRenderer;
use Imamx95\Galbe\Render\Messages;
use Imamx95\Galbe\Render\Mode;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use Imamx95\Galbe\Theme\ThemeDefinition;
use Imamx95\Galbe\Theme\ThemeInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HtmlRenderer::class)]
#[CoversClass(DataTable::class)]
#[CoversClass(SvgRenderer::class)]
final class HtmlRendererTest extends TestCase
{
    private const LONG = 'Développement commercial international et partenariats';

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

    public function testModes(): void
    {
        $chart = Chart::bar('CA');
        $svg = new SvgRenderer(Theme::Brand);

        self::assertStringContainsString('var(--galbe-background, #F5F7FA)', (new HtmlRenderer($svg))->render($chart));
        self::assertStringContainsString('var(--galbe-background, #0F1C2E)', (new HtmlRenderer($svg, Mode::Dark))->render($chart));

        $auto = new HtmlRenderer($svg, Mode::Auto);
        self::assertStringStartsWith('<figure class="galbe galbe-auto">', $auto->render($chart));
        self::assertStringContainsString('var(--galbe-background, light-dark(#F5F7FA, #0F1C2E))', $auto->render($chart));
        self::assertStringStartsWith('<span class="galbe galbe-auto galbe-inline">', $auto->render(Chart::sparkline('CA', [1])));
    }

    public function testThemePersonnaliseEnModeSombre(): void
    {
        $dark = new ThemeDefinition('#101010', '#FFFFFF', '#BBBBBB', '#333333', '#FFFFFF', ['#7FB2FF'], barRadius: 9.0);

        self::assertStringContainsString('#FFFFFF', self::darkBackground(null), 'Sans version sombre, les couleurs ne changent pas.');
        self::assertStringContainsString('#101010', self::darkBackground($dark));
        self::assertSame(2.0, (new ThemeDefinition('#FFFFFF', '#000000', '#444444', '#DDDDDD', '#000000', ['#0057B8'], barRadius: 2.0, dark: $dark))->darkVersion()->barRadius, 'Les formes restent celles du thème.');
    }

    private static function darkBackground(?ThemeDefinition $dark): string
    {
        $theme = new class($dark) implements ThemeInterface {
            public function __construct(private readonly ?ThemeDefinition $dark)
            {
            }

            public function definition(): ThemeDefinition
            {
                return new ThemeDefinition('#FFFFFF', '#000000', '#444444', '#DDDDDD', '#000000', ['#0057B8'], dark: $this->dark);
            }
        };
        preg_match('/<rect [^>]*>/', (new HtmlRenderer(new SvgRenderer($theme), Mode::Dark))->render(Chart::bar('CA')), $background);

        return $background[0] ?? '';
    }

    public function testTableauEquivalentAuGraphique(): void
    {
        $chart = Chart::bar('CA <2026>')
            ->labels(['T1', self::LONG])
            ->series('Vente', [70, null])
            ->series('Service', [40, 50])
            ->format(Format::currency('EUR', 0));

        self::assertStringEndsWith(
            '<div class="galbe-table"><table><caption>CA &lt;2026&gt;</caption>'
            .'<thead><tr><th scope="col">Trimestre</th><th scope="col">Vente</th><th scope="col">Service</th></tr></thead>'
            .'<tbody><tr><th scope="row">T1</th><td>€70</td><td>€40</td></tr>'
            .'<tr><th scope="row">'.self::LONG.'</th><td>Manquant</td><td>€50</td></tr></tbody></table></div></figure>',
            self::html($chart, new Messages(category: 'Trimestre', missing: 'Manquant')),
        );
    }

    public function testTableauDesBarresEmpileesAvecTotaux(): void
    {
        $html = self::html(Chart::bar('CA')->labels(['T1', 'T2', 'T3'])->series('A', [1, 2, null])->series('B', [3, null, null])->stacked());

        self::assertStringContainsString('<th scope="col">Total</th>', $html);
        self::assertStringContainsString('<td>1</td><td>3</td><td>4</td>', $html);
        self::assertStringContainsString('<td>2</td><td>Missing</td><td>2 (Partial total: some values are missing)</td>', $html);
        self::assertStringContainsString('<td>Missing</td><td>Missing</td><td>Missing</td>', $html);
    }

    public function testTableauVisibleSurDemande(): void
    {
        $chart = Chart::bar('CA')->labels(['T1'])->series('Vente', [70]);

        self::assertStringNotContainsString('galbe-table-visible', self::html($chart));
        self::assertStringContainsString('class="galbe-table galbe-table-visible"', self::html($chart, tableVisible: true));
    }

    public function testPasDeTableauSansDonnees(): void
    {
        $html = self::html(Chart::bar('CA'));

        self::assertStringNotContainsString('<table', $html);
        self::assertStringContainsString('No data', $html);
    }

    public function testTitreEtDescriptionDansLeSvg(): void
    {
        $chart = Chart::bar('CA')->labels(['T1'])->series('Vente', [70]);

        self::assertStringContainsString('role="img" aria-label="CA"', self::html($chart));
        self::assertStringContainsString('<title>CA</title>', self::html($chart));
        self::assertStringNotContainsString('<desc>', self::html($chart));
        self::assertStringContainsString('<title>CA</title><desc>En hausse &amp; stable</desc>', self::html($chart->description('En hausse & stable')));
    }

    public function testRenduIdentiqueEtSansIdentifiant(): void
    {
        $chart = Chart::bar('CA')->labels(['T1'])->series('Vente', [70])->description('Texte');

        self::assertSame(self::html($chart), self::html($chart));
        self::assertDoesNotMatchRegularExpression('/\sid=/', self::html($chart));
    }

    private static function html(BarChart $chart, Messages $messages = new Messages(), bool $tableVisible = false): string
    {
        return (new HtmlRenderer(new SvgRenderer(Theme::Brand)))->render($chart, messages: $messages, tableVisible: $tableVisible);
    }
}
