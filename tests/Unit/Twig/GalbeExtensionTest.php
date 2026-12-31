<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Twig;

use Imamx95\Galbe\ChartRenderer;
use Imamx95\Galbe\MessagesFactory;
use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Render\HtmlRenderer;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use Imamx95\Galbe\Twig\GalbeExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

#[CoversClass(GalbeExtension::class)]
final class GalbeExtensionTest extends TestCase
{
    public function testTailleEtTableauParDefaut(): void
    {
        $html = self::extension()->render(self::chart());

        self::assertStringContainsString('viewBox="0 0 640 320"', $html);
        self::assertStringNotContainsString('galbe-table-visible', $html);
    }

    public function testAppliqueLesOptions(): void
    {
        $html = self::extension()->render(self::chart(), ['size' => 'large', 'table' => 'visible']);

        self::assertStringContainsString('viewBox="0 0 960 400"', $html);
        self::assertStringContainsString('galbe-table-visible', $html);
    }

    /**
     * @param array<mixed> $options
     */
    #[DataProvider('optionsInvalides')]
    public function testRefuseUneOptionInvalide(array $options, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        self::extension()->render(self::chart(), $options);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function optionsInvalides(): iterable
    {
        yield 'faute de frappe' => [['siez' => 'compact'], 'Unknown option "siez" for galbe(), expected one of: size, table.'];
        yield 'liste' => [['compact'], 'Unknown option "0"'];
        yield 'taille inconnue' => [['size' => 'huge'], 'Invalid value \'huge\' for the option "size"'];
        yield 'mauvais type' => [['table' => true], 'Invalid value true for the option "table"'];
    }

    public function testOptionsDExport(): void
    {
        $extension = self::extension();
        $svg = (string) base64_decode(substr($extension->dataUri(self::chart(), ['size' => 'compact', 'dark' => true]), 26), true);

        self::assertStringContainsString('width="320" height="200"', $svg);
        self::assertStringContainsString('#0F1C2E', $svg);
        self::assertNotSame($extension->dataUri(self::chart()), $extension->dataUri(self::chart(), ['print' => true]));
    }

    /**
     * @param array<mixed> $options
     */
    #[DataProvider('optionsDExportInvalides')]
    public function testRefuseUneOptionDExportInvalide(array $options, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        self::extension()->dataUri(self::chart(), $options);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function optionsDExportInvalides(): iterable
    {
        yield 'option d\'affichage' => [['table' => 'visible'], 'Unknown option "table" for galbe_data_uri(), expected one of: size, dark, print.'];
        yield 'taille inconnue' => [['size' => 'huge'], 'Invalid value \'huge\' for the option "size" of galbe_data_uri()'];
        yield 'mauvais type' => [['print' => 'yes'], 'Invalid value \'yes\' for the option "print" of galbe_data_uri(), expected true or false.'];
    }

    public function testRaccourcis(): void
    {
        $extension = self::extension();

        self::assertSame($extension->render(Chart::sparkline('CA', [1, 2])), $extension->sparkline([1, 2], 'CA'));
        self::assertSame($extension->render(Chart::progress('CA', 695, 750)), $extension->progress(695, 750, 'CA'));
    }

    public function testLesRaccourcisAcceptentLesDecimauxDeDoctrine(): void
    {
        $twig = new Environment(new ArrayLoader(['page' => "{{ galbe_progress('695.5', '750.00', 'CA') }}{{ galbe_sparkline(['1.5', null], 'CA') }}"]));
        $twig->addExtension(self::extension());

        $html = $twig->render('page');

        self::assertMatchesRegularExpression('~<desc>695[.,]5 / 750 \(~', $html);
        self::assertMatchesRegularExpression('~<desc>1[.,]5</desc>~', $html);
    }

    public function testTraduitLesMessages(): void
    {
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id, array $parameters, string $domain): string => $domain.':'.$id,
        );

        self::assertStringContainsString('>galbe:No data</text>', self::extension($translator)->render(Chart::bar('CA')));
        self::assertStringContainsString('>galbe:Category</th>', self::extension($translator)->render(self::chart()));
        self::assertStringContainsString('>galbe:No data</text>', (string) base64_decode(substr(self::extension($translator)->dataUri(Chart::bar('CA')), 26), true));
    }

    private static function extension(?TranslatorInterface $translator = null): GalbeExtension
    {
        $svg = new SvgRenderer(Theme::Brand);
        $messages = new MessagesFactory($translator);

        return new GalbeExtension(new HtmlRenderer($svg), new ChartRenderer($svg, $messages), $messages);
    }

    private static function chart(): BarChart
    {
        return Chart::bar('CA')->labels(['T1'])->series('Vente', [70]);
    }
}
