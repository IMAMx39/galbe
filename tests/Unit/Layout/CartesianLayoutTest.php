<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Layout;

use Imamx95\Galbe\Layout\CartesianLayout;
use Imamx95\Galbe\Layout\Legend;
use Imamx95\Galbe\Layout\LegendItem;
use Imamx95\Galbe\Layout\Text;
use Imamx95\Galbe\Layout\TextMeasurer;
use Imamx95\Galbe\Scale\LinearDomain;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CartesianLayout::class)]
#[CoversClass(Legend::class)]
#[CoversClass(LegendItem::class)]
#[CoversClass(Text::class)]
final class CartesianLayoutTest extends TestCase
{
    private const FONT = 12.0;

    public function testAfficheTousLesLibellesQuandIlsTiennent(): void
    {
        $layout = self::layout(['T1', 'T2', 'T3', 'T4']);

        self::assertSame(['T1', 'T2', 'T3', 'T4'], self::contents($layout->labels));
        self::assertNull($layout->labels[0]->full);
        self::assertSame($layout->categories->center(2), $layout->labels[2]->x);
    }

    public function testTronqueLesLibellesLongsEtGardeLeTexteComplet(): void
    {
        $long = 'Développement commercial international';
        $layout = self::layout([$long, 'Achats', 'Ventes', 'Support', 'Direction']);

        self::assertCount(5, $layout->labels);
        self::assertStringEndsWith('…', $layout->labels[0]->content);
        self::assertSame($long, $layout->labels[0]->full);
    }

    public function testAfficheUnLibelleSurNQuandIlsSontTropNombreux(): void
    {
        $labels = array_map(static fn (int $day): string => 'Jour '.$day, range(1, 90));
        $layout = self::layout($labels);

        self::assertLessThan(20, \count($layout->labels));
        self::assertGreaterThan(5, \count($layout->labels));
        self::assertSame('Jour 1', $layout->labels[0]->content);
        self::assertSame(90, $layout->categories->count);
    }

    /**
     * @param list<string> $labels
     */
    #[DataProvider('jeuxDeLibelles')]
    public function testAucunTexteNeSeChevaucheNiNeSort(array $labels, float $width, float $height): void
    {
        $layout = self::layout($labels, $width, $height, ['Vente', 'Service']);

        $previousEnd = 0.0;
        foreach ($layout->labels as $label) {
            $half = TextMeasurer::width($label->content, self::FONT) / 2;
            self::assertGreaterThanOrEqual($previousEnd, $label->x - $half + 1e-6);
            $previousEnd = $label->x + $half;
        }
        self::assertLessThanOrEqual($width, $previousEnd);

        foreach ($layout->ticks as $tick) {
            self::assertGreaterThanOrEqual(0, $tick->x - TextMeasurer::width($tick->content, self::FONT));
        }
        self::assertGreaterThan($layout->left, $layout->right);
        self::assertGreaterThan($layout->top, $layout->bottom);
        self::assertLessThan($height, $layout->bottom);
    }

    /**
     * @return iterable<string, array{list<string>, float, float}>
     */
    public static function jeuxDeLibelles(): iterable
    {
        $long = 'Développement commercial international';
        foreach (['compact' => [320.0, 200.0], 'large' => [960.0, 400.0]] as $name => [$width, $height]) {
            yield $name.', un seul' => [[$long], $width, $height];
            yield $name.', douze longs' => [array_fill(0, 12, $long), $width, $height];
            yield $name.', trois cent soixante-cinq' => [array_fill(0, 365, $long), $width, $height];
            yield $name.', vides' => [['', ''], $width, $height];
        }
    }

    public function testPlaceLesGraduationsEnFaceDeLeurValeur(): void
    {
        $layout = self::layout(['T1']);

        self::assertCount(6, $layout->ticks);
        self::assertEqualsWithDelta(Text::centeredBaseline($layout->bottom, self::FONT), $layout->ticks[0]->y, 1e-9);
        self::assertEqualsWithDelta(Text::centeredBaseline($layout->top, self::FONT), $layout->ticks[5]->y, 1e-9);
    }

    public function testLegendeSurPlusieursLignes(): void
    {
        $short = Legend::create(['Vente', 'Service'], 12, 12, 308, self::FONT);
        $long = Legend::create(array_fill(0, 6, 'Développement commercial'), 12, 12, 308, self::FONT);

        self::assertSame($short->items[0]->text->y, $short->items[1]->text->y);
        self::assertGreaterThan($short->height, $long->height);
        foreach ($long->items as $item) {
            self::assertLessThanOrEqual(308, $item->text->x + TextMeasurer::width($item->text->content, self::FONT));
        }
    }

    public function testLegendeTropLongueTronquee(): void
    {
        $name = str_repeat('Développement ', 10);
        $item = Legend::create([$name], 12, 12, 308, self::FONT)->items[0];

        self::assertStringEndsWith('…', $item->text->content);
        self::assertSame($name, $item->text->full);
    }

    public function testSansLegende(): void
    {
        self::assertSame(0.0, Legend::create([], 12, 12, 308, self::FONT)->height);
        self::assertLessThan(self::layout(['T1'], legend: ['Vente', 'Service'])->top, self::layout(['T1'])->top);
    }

    /**
     * @param list<string> $labels
     * @param list<string> $legend
     */
    private static function layout(array $labels, float $width = 640, float $height = 320, array $legend = []): CartesianLayout
    {
        return CartesianLayout::create(
            LinearDomain::fromValues([100]),
            ['0 €', '20 €', '40 €', '60 €', '80 €', '100 €'],
            $labels,
            $legend,
            $width,
            $height,
            self::FONT,
            0.3,
        );
    }

    /**
     * @param list<Text> $texts
     *
     * @return list<string>
     */
    private static function contents(array $texts): array
    {
        return array_map(static fn (Text $text): string => $text->content, $texts);
    }
}
