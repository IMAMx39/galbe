<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Integration;

use Imamx95\Galbe\ChartRenderer;
use Imamx95\Galbe\GalbeBundle;
use Imamx95\Galbe\Model\Chart;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

#[CoversClass(GalbeBundle::class)]
final class GalbeBundleTest extends TestCase
{
    private ?TestKernel $kernel = null;

    protected function tearDown(): void
    {
        if (null !== $this->kernel) {
            $this->kernel->shutdown();
            (new Filesystem())->remove($this->kernel->workDir());
        }
        restore_exception_handler();
    }

    public function testThemeBrandParDefaut(): void
    {
        self::assertSame('brand', $this->boot()->getContainer()->getParameter('galbe.theme'));
    }

    public function testThemeConfigurable(): void
    {
        self::assertSame('soft', $this->boot(['theme' => 'soft'])->getContainer()->getParameter('galbe.theme'));
    }

    public function testThemeInconnuRefuse(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->boot(['theme' => 'fluo']);
    }

    public function testModeConfigurable(): void
    {
        self::assertSame('light', $this->boot()->getContainer()->getParameter('galbe.mode'));
        self::assertStringContainsString('light-dark(', $this->twig(['mode' => 'auto'])->createTemplate("{{ galbe_sparkline([1], 'CA') }}")->render());
    }

    public function testExporteUneImage(): void
    {
        $twig = $this->twig(['mode' => 'dark']);
        $container = $this->kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $renderer = $container->get(ChartRenderer::class);
        self::assertInstanceOf(ChartRenderer::class, $renderer);
        $chart = Chart::sparkline('CA', [1, 2]);

        self::assertSame(
            '<img src="'.$renderer->toDataUri($chart).'" alt="CA">',
            $twig->createTemplate('<img src="{{ galbe_data_uri(chart) }}" alt="{{ chart.title }}">')->render(['chart' => $chart]),
        );
    }

    public function testAfficheUnGraphiqueDansTwig(): void
    {
        $html = $this->twig(['theme' => 'soft'])
            ->createTemplate("{{ galbe(chart, { size: 'compact' }) }}")
            ->render(['chart' => Chart::bar('CA <2026>')->labels(['T1'])->series('Vente', [70])]);

        self::assertStringStartsWith('<figure class="galbe"><svg ', $html);
        self::assertStringContainsString('viewBox="0 0 320 200"', $html);
        self::assertStringContainsString('#6A4CE2', $html, 'Le thème configuré s\'applique.');
        self::assertStringContainsString('<caption>CA &lt;2026&gt;</caption>', $html);
    }

    public function testTraduitLesTextesDuBundle(): void
    {
        $twig = $this->twig();
        $translator = $this->kernel->getContainer()->get('translator');
        self::assertInstanceOf(LocaleAwareInterface::class, $translator);

        foreach (['fr' => 'Aucune donnée', 'en' => 'No data', 'de' => 'No data'] as $locale => $message) {
            $translator->setLocale($locale);

            self::assertStringContainsString('>'.$message.'</text>', $twig->createTemplate("{{ galbe_sparkline([], 'CA') }}")->render());
        }
    }

    public function testLesFichiersPublicsSontAuBonEndroit(): void
    {
        $path = (new GalbeBundle())->getPath();

        self::assertFileExists($path.'/public/galbe.css');
        self::assertFileExists($path.'/public/galbe.js');
        self::assertFileExists($path.'/translations/galbe.en.php');
        self::assertFileExists($path.'/translations/galbe.fr.php');
    }

    /**
     * @param array<string, mixed> $config
     */
    private function twig(array $config = []): Environment
    {
        $container = $this->boot($config)->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        return $twig;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function boot(array $config = []): TestKernel
    {
        $this->kernel = new TestKernel($config);
        $this->kernel->boot();

        return $this->kernel;
    }
}
