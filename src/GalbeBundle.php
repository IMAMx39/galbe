<?php

declare(strict_types=1);

namespace Imamx95\Galbe;

use Imamx95\Galbe\Theme\Theme;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class GalbeBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $root = $definition->rootNode();
        if (!$root instanceof ArrayNodeDefinition) {
            throw new \LogicException('La racine de la configuration doit être un tableau.');
        }

        $root
            ->children()
                ->enumNode('theme')
                    ->info('Thème utilisé quand un graphique n\'en précise pas.')
                    ->values(array_column(Theme::cases(), 'value'))
                    ->defaultValue(Theme::Marque->value)
                ->end()
            ->end()
        ;
    }

    /**
     * @param array{theme: string} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()->set('galbe.theme', $config['theme']);
    }
}
