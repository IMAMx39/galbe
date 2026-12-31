<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

use Imamx95\Galbe\Theme\ThemeInterface;

/**
 * Options shared by every type of chart.
 *
 * @internal
 */
final readonly class ChartOptions
{
    /**
     * @throws InvalidChartException
     */
    public function __construct(
        public string $title,
        public NumberFormat $format = new NumberFormat(),
        public ?ThemeInterface $theme = null,
        public ?string $emptyMessage = null,
        public ?string $description = null,
    ) {
        if ('' === trim($title)) {
            throw new InvalidChartException('A chart title is required: it is used as the accessible name.');
        }
    }
}
