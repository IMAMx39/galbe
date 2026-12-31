<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Tests\Unit\Theme;

use Imamx95\Galbe\Theme\Theme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Theme::class)]
final class ThemeTest extends TestCase
{
    public function testValeursPubliquesStables(): void
    {
        self::assertSame(['marque', 'editorial', 'doux'], array_column(Theme::cases(), 'value'));
    }
}
