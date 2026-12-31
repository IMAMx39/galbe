<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Demo;

use Imamx95\Galbe\GalbeBundle;
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Model\Format;
use Imamx95\Galbe\Theme\Theme;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;

/**
 * Local demo of the bundle: run "composer demo", then open http://localhost:8000.
 */
final class DemoKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new GalbeBundle();
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/galbe-demo/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/galbe-demo/log';
    }

    public function page(Request $request, Environment $twig, LocaleSwitcher $localeSwitcher): Response
    {
        $theme = Theme::tryFrom($request->query->getString('theme')) ?? Theme::Brand;
        $locale = 'en' === $request->query->getString('locale') ? 'en' : 'fr';
        $localeSwitcher->setLocale($locale);

        return new Response($twig->render('index.html.twig', [
            'theme' => $theme,
            'themes' => Theme::cases(),
            'locale' => $locale,
            'charts' => $this->charts($theme),
        ]));
    }

    public function css(): Response
    {
        return new BinaryFileResponse(__DIR__.'/../public/galbe.css', headers: ['Content-Type' => 'text/css']);
    }

    public function js(): Response
    {
        return new BinaryFileResponse(__DIR__.'/../public/galbe.js', headers: ['Content-Type' => 'text/javascript']);
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'demo',
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
            'translator' => ['enabled' => true, 'fallbacks' => ['en']],
        ]);
        $container->extension('galbe', ['mode' => 'auto']);
        $container->services()->set('kernel', self::class)->synthetic()->public()->tag('controller.service_arguments');
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('demo', '/')->controller('kernel::page');
        $routes->add('demo_css', '/galbe.css')->controller('kernel::css');
        $routes->add('demo_js', '/galbe.js')->controller('kernel::js');
    }

    /**
     * @return list<array{title: string, chart: ChartInterface, options: array<string, string>}>
     */
    private function charts(Theme $theme): array
    {
        $compact = Format::currency('EUR', compact: true);
        $months = ['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin'];
        $days = $visits = [];
        for ($day = 0; $day < 90; ++$day) {
            $days[] = new \DateTimeImmutable('2026-01-01 +'.$day.' days');
            $visits[] = (int) (120 + 80 * sin($day / 9));
        }

        $charts = [
            [Chart::bar('Chiffre d\'affaires 2026')->labels(['T1', 'T2', 'T3', 'T4'])->series('Vente', [70000, 84000, 86000, 110000])->format($compact)->highlight(3)->description('En hausse sur les quatre trimestres.'), ['table' => 'visible']],
            [Chart::bar('Vente et service, une valeur manquante')->labels(['T1', 'T2', 'T3', 'T4'])->series('Vente', [70, 84, 86, 110])->series('Service', [40, 50, null, 64]), ['table' => 'visible']],
            [Chart::bar('Vente et service empilés')->labels(['T1', 'T2', 'T3', 'T4'])->series('Vente', [70, 84, 86, 110])->series('Service', [40, 50, null, 64])->stacked(), []],
            [Chart::line('Chiffre d\'affaires mensuel comparé à 2025')->labels($months)->series('2026', [42000, 48000, 45000, 53000, 61000, 58000])->compareTo('2025', [38000, 40000, 41000, 45000, 44000, 50000])->format($compact), []],
            [Chart::line('Température, une mesure manquante')->labels($months)->series('Paris', [4, 6, 9, null, 16, 20])->area()->smooth(), []],
            [Chart::horizontalBar('Ventes par service')->labels(['Développement commercial international', 'Achats', 'Ventes', 'Support'])->series('CA', [70000, 84000, 12000, 0])->format($compact), []],
            [Chart::donut('Répartition du chiffre d\'affaires')->labels(['Vente', 'Service', 'Formation', 'Conseil', 'Export', 'Licences', 'Divers'])->series('CA', [500000, 300000, 200000, 100000, 60000, 40000, 20000])->centerLabel('CA annuel')->format($compact), []],
            [Chart::bar('Résultat mensuel, avec des négatifs')->labels($months)->series('Résultat', [12000, -8000, 0, 25000, -30000, 18000])->format($compact), []],
            [Chart::bar('Effectifs par service, libellés longs')->labels(['Développement commercial international', 'Achats', 'Ventes', 'Support', 'Ressources humaines'])->series('2025', [12, 8, 31, 14, 5])->series('2026', [15, 9, 36, 12, 6]), []],
            [Chart::bar('Visites par jour, 90 jours')->labels($days, Format::date('d MMM'))->series('Visites', $visits), ['size' => 'compact']],
            [Chart::bar('Taux de réussite')->labels([2024, 2025, 2026])->series('Taux', [0.62, 0.71, 0.84])->format(Format::percent()), ['size' => 'compact']],
            [Chart::bar('Une seule valeur')->labels(['2026'])->series('CA', [1234567.5])->format(Format::currency('EUR')), ['size' => 'compact']],
            [Chart::progress('Objectif annuel', 695000, 750000)->format($compact), ['size' => 'compact']],
            [Chart::progress('Objectif dépassé', 820, 750), ['size' => 'compact']],
            [Chart::bar('Sans données'), ['size' => 'compact']],
        ];

        $items = [];
        foreach ($charts as [$chart, $options]) {
            $items[] = ['title' => $chart->title, 'chart' => $chart->theme($theme), 'options' => $options];
        }

        return $items;
    }
}
