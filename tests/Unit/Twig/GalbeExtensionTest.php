<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Twig;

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

    public function testTraduitLesMessages(): void
    {
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id, array $parameters, string $domain): string => $domain.':'.$id,
        );

        self::assertStringContainsString('>galbe:No data</text>', self::extension($translator)->render(Chart::bar('CA')));
        self::assertStringContainsString('>galbe:Category</th>', self::extension($translator)->render(self::chart()));
    }

    private static function extension(?TranslatorInterface $translator = null): GalbeExtension
    {
        return new GalbeExtension(new HtmlRenderer(new SvgRenderer(Theme::Brand)), $translator);
    }

    private static function chart(): BarChart
    {
        return Chart::bar('CA')->labels(['T1'])->series('Vente', [70]);
    }
}
