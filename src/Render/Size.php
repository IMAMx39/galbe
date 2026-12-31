<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Dimensions a chart is designed for. The SVG then adapts to its container.
 */
enum Size: string
{
    case Compact = 'compact';
    case Standard = 'standard';
    case Large = 'large';

    public function width(): float
    {
        return match ($this) {
            self::Compact => 320.0,
            self::Standard => 640.0,
            self::Large => 960.0,
        };
    }

    public function height(): float
    {
        return match ($this) {
            self::Compact => 200.0,
            self::Standard => 320.0,
            self::Large => 400.0,
        };
    }

    public function fontSize(): float
    {
        return match ($this) {
            self::Compact => 11.0,
            self::Standard => 12.0,
            self::Large => 13.0,
        };
    }
}
