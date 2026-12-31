<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Integration;

use Imamx95\Galbe\GalbeBundle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Filesystem\Filesystem;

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

    public function testThemeMarqueParDefaut(): void
    {
        self::assertSame('marque', $this->boot()->getContainer()->getParameter('galbe.theme'));
    }

    public function testThemeConfigurable(): void
    {
        self::assertSame('doux', $this->boot(['theme' => 'doux'])->getContainer()->getParameter('galbe.theme'));
    }

    public function testThemeInconnuRefuse(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->boot(['theme' => 'fluo']);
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
