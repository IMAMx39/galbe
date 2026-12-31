<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Render;

use Imamx95\Galbe\Model\BarChart;
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Render\Messages;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Messages::class)]
#[CoversClass(SvgRenderer::class)]
final class EmptyStateTest extends TestCase
{
    #[DataProvider('graphiquesVides')]
    public function testAfficheUnMessage(BarChart $chart): void
    {
        $svg = self::svg($chart);

        self::assertStringContainsString('>No data</text>', $svg);
        self::assertStringNotContainsString('<path', $svg);
        self::assertStringNotContainsString('<line', $svg);
    }

    /**
     * @return iterable<string, array{BarChart}>
     */
    public static function graphiquesVides(): iterable
    {
        yield 'aucune série' => [Chart::bar('CA')];
        yield 'série sans valeurs' => [Chart::bar('CA')->labels(['T1'])->series('Vente', [])];
        yield 'valeurs toutes manquantes' => [Chart::bar('CA')->labels(['T1'])->series('Vente', [null])];
    }

    public function testMessageTraduitPuisPersonnalise(): void
    {
        $messages = new Messages(empty: 'Aucune donnée');

        self::assertStringContainsString('>Aucune donnée</text>', self::svg(Chart::bar('CA'), $messages));
        self::assertStringContainsString('>Pas de vente &lt;b&gt;</text>', self::svg(Chart::bar('CA')->emptyMessage('Pas de vente <b>'), $messages));
    }

    public function testMessageTropLongTronque(): void
    {
        $message = str_repeat('Aucune vente ', 30);
        $svg = self::svg(Chart::bar('CA')->emptyMessage($message));

        self::assertStringContainsString('<title>'.$message.'</title>', $svg);
        self::assertStringContainsString('…</text>', $svg);
    }

    public function testPasDeMessageAvecDesDonnees(): void
    {
        $chart = Chart::bar('CA')->labels(['T1'])->series('Vente', [0])->emptyMessage('Rien');

        self::assertStringNotContainsString('Rien', self::svg($chart));
    }

    private static function svg(BarChart $chart, Messages $messages = new Messages()): string
    {
        return (new SvgRenderer(Theme::Brand))->render($chart, messages: $messages);
    }
}
