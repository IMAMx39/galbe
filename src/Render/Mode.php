<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Light or dark version of the charts on a page.
 *
 * @internal
 */
enum Mode: string
{
    case Light = 'light';
    case Dark = 'dark';

    /** Follows the preference of the system. */
    case Auto = 'auto';
}
