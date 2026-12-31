<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Render\RenderOptions;
use Imamx95\Galbe\Render\Size;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\TestCase;

/**
 * Tools to read the SVG of a chart.
 */
abstract class SvgTestCase extends TestCase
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
    protected static function assertMatchesSnapshot(string $name, ChartInterface $chart): void
    {
        self::assertSvgMatchesSnapshot($name, self::svg($chart));
    }

    protected static function assertSvgMatchesSnapshot(string $name, string $svg): void
    {
        $file = __DIR__.'/snapshots/'.$name.'.svg';
        $svg = str_replace('><', ">\n<", $svg)."\n";
        if (false !== getenv('UPDATE_SNAPSHOTS')) {
            file_put_contents($file, $svg);
        }

        self::assertStringEqualsFile($file, $svg);
    }

    /**
     * Draws the chart in every size and theme, and checks that the result is valid.
     */
    protected static function assertCanBeDrawn(ChartInterface $chart): void
    {
        foreach (Theme::cases() as $theme) {
            foreach (Size::cases() as $size) {
                $svg = (new SvgRenderer($theme))->render($chart, new RenderOptions($size));

                self::xpath($svg);
                self::assertDoesNotMatchRegularExpression('/"[^"]*\b(nan|inf)\b[^"]*"/i', $svg);
            }
        }
    }

    protected static function svg(ChartInterface $chart): string
    {
        return (new SvgRenderer(Theme::Brand))->render($chart);
    }

    protected static function xpath(string $svg): \DOMXPath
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
    protected static function all(\DOMXPath $xpath, string $query): array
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
    protected static function texts(\DOMXPath $xpath, string $query): array
    {
        return array_map(static fn (\DOMElement $element): string => $element->textContent, self::all($xpath, $query));
    }
}
