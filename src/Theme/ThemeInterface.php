<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Theme;

/**
 * Implement this interface to provide your own theme.
 */
interface ThemeInterface
{
    public function definition(): ThemeDefinition;
}
