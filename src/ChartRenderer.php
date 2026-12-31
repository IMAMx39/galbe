<?php

declare(strict_types=1);

namespace Imamx95\Galbe;

use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Model\InvalidChartException;
use Imamx95\Galbe\Render\RenderOptions;
use Imamx95\Galbe\Render\SvgRenderer;

/**
 * Exports charts as standalone SVG images, for files, e-mails and PDF.
 *
 * Inject it as a service. To display a chart on a page, use the galbe() function of Twig.
 */
final readonly class ChartRenderer
{
    /**
     * @internal
     */
    public function __construct(
        private SvgRenderer $renderer,
        private MessagesFactory $messages = new MessagesFactory(),
    ) {
    }

    /**
     * SVG that depends on neither the page nor its stylesheet.
     *
     * @throws InvalidChartException
     */
    public function toSvg(ChartInterface $chart, RenderOptions $options = new RenderOptions()): string
    {
        return $this->renderer->render($chart, $options, null, $this->messages->create());
    }

    /**
     * Same SVG, to use as the source of an image.
     *
     * @throws InvalidChartException
     */
    public function toDataUri(ChartInterface $chart, RenderOptions $options = new RenderOptions()): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->toSvg($chart, $options));
    }
}
