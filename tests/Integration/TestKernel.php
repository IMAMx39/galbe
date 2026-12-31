<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Integration;

use Imamx95\Galbe\GalbeBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

final class TestKernel extends Kernel
{
    /**
     * @param array<string, mixed> $galbeConfig
     */
    public function __construct(private readonly array $galbeConfig = [])
    {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new GalbeBundle();
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', [
                'secret' => 'test',
                'test' => true,
                'http_method_override' => false,
                'handle_all_throwables' => true,
                'php_errors' => ['log' => true],
                'translator' => ['enabled' => true, 'fallbacks' => ['en']],
            ]);
            $container->loadFromExtension('galbe', $this->galbeConfig);
        });
    }

    public function getProjectDir(): string
    {
        return $this->workDir();
    }

    public function getCacheDir(): string
    {
        return $this->workDir().'/cache';
    }

    public function getLogDir(): string
    {
        return $this->workDir().'/log';
    }

    public function workDir(): string
    {
        return sys_get_temp_dir().'/galbe-tests/'.hash('xxh128', serialize($this->galbeConfig));
    }
}
