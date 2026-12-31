<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Render\Markup;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Markup::class)]
final class MarkupTest extends TestCase
{
    public function testEcritDesElementsImbriques(): void
    {
        $markup = (new Markup())
            ->start('g', ['fill' => '#000', 'stroke' => null])
            ->empty('rect', ['x' => 1, 'y' => 2.5])
            ->append((new Markup())->element('text', 'T1'))
            ->end();

        self::assertSame('<g fill="#000"><rect x="1" y="2.5"/><text>T1</text></g>', $markup->toString());
    }

    #[DataProvider('textesHostiles')]
    public function testEchappeTextesEtAttributs(string $text): void
    {
        $svg = (new Markup())->element('text', $text, ['data-name' => $text])->toString();

        $document = new \DOMDocument();
        self::assertTrue($document->loadXML($svg));
        $element = $document->documentElement;
        self::assertNotNull($element);
        self::assertSame(1, $document->getElementsByTagName('*')->length);
        self::assertSame(1, $element->attributes->length);
        self::assertSame($text, $element->textContent);
        self::assertSame($text, $element->getAttribute('data-name'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function textesHostiles(): iterable
    {
        yield 'balise' => ['<script>alert(1)</script>'];
        yield 'fin de texte' => ['</text><script>alert(1)</script>'];
        yield 'guillemets doubles' => ['" onload="alert(1)'];
        yield 'guillemets simples' => ["' onload='alert(1)"];
        yield 'entité' => ['&lt;b&gt; &amp; &#60;'];
        yield 'CDATA' => [']]><![CDATA['];
    }

    #[DataProvider('octetsInvalides')]
    public function testResteLisibleAvecDesOctetsInvalides(string $text): void
    {
        $svg = (new Markup())->element('text', $text)->toString();

        self::assertTrue((new \DOMDocument())->loadXML($svg));
        self::assertStringContainsString("\u{FFFD}", html_entity_decode($svg, \ENT_QUOTES | \ENT_XML1, 'UTF-8'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function octetsInvalides(): iterable
    {
        yield 'ISO-8859-1' => ["Caf\xE9"];
        yield 'octet nul' => ["a\0b"];
        yield 'caractère de contrôle' => ["a\x1Bb"];
    }

    #[DataProvider('nombres')]
    public function testEcritLesNombresSansLocale(int|float $number, string $expected): void
    {
        self::assertSame($expected, Markup::number($number));
    }

    /**
     * @return iterable<string, array{int|float, string}>
     */
    public static function nombres(): iterable
    {
        yield 'entier' => [100, '100'];
        yield 'zéros finaux' => [12.5, '12.5'];
        yield 'arrondi' => [1 / 3, '0.33'];
        yield 'grand' => [1234567.0, '1234567'];
        yield 'zéro négatif' => [-0.001, '0'];
    }

    public function testRefuseUnElementNonFerme(): void
    {
        $this->expectException(\LogicException::class);

        (new Markup())->start('g')->toString();
    }

    public function testRefuseUneFermetureEnTrop(): void
    {
        $this->expectException(\LogicException::class);

        (new Markup())->end();
    }
}
