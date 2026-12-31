<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit;

use Imamx95\Galbe\ChartRenderer;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Runs the examples of the documentation. After a change of rendering, "composer docs" writes their images again.
 */
final class DocumentationTest extends TestCase
{
    private const ROOT = __DIR__.'/../../';

    private string $locale;

    protected function setUp(): void
    {
        $this->locale = \Locale::getDefault();
        \Locale::setDefault('fr_FR');
    }

    protected function tearDown(): void
    {
        \Locale::setDefault($this->locale);
    }

    #[DataProvider('examples')]
    public function testLImageCorrespondAuCode(string $title, string $image, string $code): void
    {
        $chart = eval('use Imamx95\Galbe\Model\Chart; use Imamx95\Galbe\Model\Format; '.$code.' return $chart;');
        self::assertInstanceOf(ChartInterface::class, $chart);

        $svg = (new ChartRenderer(new SvgRenderer(Theme::Brand)))->toSvg($chart);
        if ('1' === getenv('GALBE_UPDATE_DOCS')) {
            file_put_contents(self::ROOT.$image, $svg."\n");
        }

        self::assertFileExists(self::ROOT.$image);
        self::assertStringContainsString('aria-label="'.htmlspecialchars($title, \ENT_QUOTES | \ENT_XML1).'"', $svg);
        self::assertSame(self::content($svg), self::content((string) file_get_contents(self::ROOT.$image)), 'Run "composer docs" and look at the images.');
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function examples(): iterable
    {
        foreach (['README.md' => '', 'docs/EXEMPLES.md' => 'docs/'] as $file => $folder) {
            preg_match_all('/!\[([^]]+)]\(((?:docs\/)?images\/exemples\/[a-z-]+\.svg)\)\s+```php\n(.*?)```/s', (string) file_get_contents(self::ROOT.$file), $matches, \PREG_SET_ORDER);
            foreach ($matches as [, $title, $image, $code]) {
                yield $file.' : '.$title => [$title, $folder.$image, $code];
            }
        }
    }

    public function testChaqueImageEstUtilisee(): void
    {
        $used = array_unique(array_column(iterator_to_array(self::examples(), false), 1));
        $files = array_map(static fn (string $path): string => 'docs/images/exemples/'.basename($path), glob(self::ROOT.'docs/images/exemples/*.svg') ?: []);

        self::assertCount(7, $files);
        self::assertEqualsCanonicalizing($files, $used);
    }

    /**
     * The spaces inside numbers depend on the version of ICU, and may move a text slightly.
     *
     * @return list<string>
     */
    private static function content(string $svg): array
    {
        preg_match_all('/<(\w+)[^>]*>([^<]*)/', $svg, $matches, \PREG_SET_ORDER);

        return array_map(static fn (array $match): string => $match[1].' '.trim((string) preg_replace('/[\s\p{Z}]+/u', ' ', $match[2])), $matches);
    }
}
