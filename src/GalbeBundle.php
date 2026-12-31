<?php

declare(strict_types=1);

namespace Imamx95\Galbe;

use Imamx95\Galbe\Render\HtmlRenderer;
use Imamx95\Galbe\Render\Mode;
use Imamx95\Galbe\Render\SvgRenderer;
use Imamx95\Galbe\Theme\Theme;
use Imamx95\Galbe\Twig\GalbeExtension;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class GalbeBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->enumNode('theme')
                    ->info('Theme used when a chart does not set one.')
                    ->values(array_column(Theme::cases(), 'value'))
                    ->defaultValue(Theme::Brand->value)
                ->end()
                ->enumNode('mode')
                    ->info('Light or dark version on screen. "auto" follows the preference of the system.')
                    ->values(array_column(Mode::cases(), 'value'))
                    ->defaultValue(Mode::Light->value)
                ->end()
            ->end()
        ;
    }

    /**
     * @param array{theme: string, mode: string} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('galbe.theme', $config['theme'])
            ->set('galbe.mode', $config['mode']);

        $services = $container->services();
        $services->set('galbe.svg_renderer', SvgRenderer::class)
            ->args([Theme::from($config['theme'])]);
        $services->set('galbe.html_renderer', HtmlRenderer::class)
            ->args([service('galbe.svg_renderer'), Mode::from($config['mode'])]);
        $services->set('galbe.messages_factory', MessagesFactory::class)
            ->args([service('translator')->nullOnInvalid()]);
        $services->set('galbe.chart_renderer', ChartRenderer::class)
            ->args([service('galbe.svg_renderer'), service('galbe.messages_factory')]);
        $services->alias(ChartRenderer::class, 'galbe.chart_renderer');
        $services->set('galbe.twig_extension', GalbeExtension::class)
            ->args([service('galbe.html_renderer'), service('galbe.chart_renderer'), service('galbe.messages_factory')])
            ->tag('twig.extension');
    }
}
