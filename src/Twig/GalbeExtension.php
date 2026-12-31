<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Twig;

use Imamx95\Galbe\ChartRenderer;
use Imamx95\Galbe\MessagesFactory;
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Render\HtmlRenderer;
use Imamx95\Galbe\Render\RenderOptions;
use Imamx95\Galbe\Render\Size;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @internal
 */
final class GalbeExtension extends AbstractExtension
{
    private const OPTIONS = ['size', 'table'];
    private const EXPORT_OPTIONS = ['size', 'dark', 'print'];
    private const TABLE = ['hidden', 'visible'];

    public function __construct(
        private readonly HtmlRenderer $renderer,
        private readonly ChartRenderer $exporter,
        private readonly MessagesFactory $messages = new MessagesFactory(),
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('galbe', $this->render(...), ['is_safe' => ['html']]),
            new TwigFunction('galbe_sparkline', $this->sparkline(...), ['is_safe' => ['html']]),
            new TwigFunction('galbe_progress', $this->progress(...), ['is_safe' => ['html']]),
            new TwigFunction('galbe_data_uri', $this->dataUri(...)),
        ];
    }

    /**
     * @param array<mixed> $options size: compact, standard or large; table: hidden or visible
     *
     * @throws \InvalidArgumentException if an option or its value is unknown
     */
    public function render(ChartInterface $chart, array $options = []): string
    {
        self::checkNames('galbe', $options, self::OPTIONS);
        $size = self::size('galbe', $options);
        $table = self::choice('galbe', $options, 'table', self::TABLE, 'hidden');

        return $this->renderer->render($chart, new RenderOptions($size), $this->messages->create(), 'visible' === $table);
    }

    /**
     * @param array<int|float|string|null> $values
     */
    public function sparkline(array $values, string $title): string
    {
        return $this->render(Chart::sparkline($title, $values));
    }

    public function progress(int|float|string $value, int|float|string $target, string $title): string
    {
        return $this->render(Chart::progress($title, $value, $target));
    }

    /**
     * Source of an image, for PDF and e-mails.
     *
     * @param array<mixed> $options size: compact, standard or large; dark and print: booleans
     *
     * @throws \InvalidArgumentException if an option or its value is unknown
     */
    public function dataUri(ChartInterface $chart, array $options = []): string
    {
        self::checkNames('galbe_data_uri', $options, self::EXPORT_OPTIONS);

        return $this->exporter->toDataUri($chart, new RenderOptions(
            self::size('galbe_data_uri', $options),
            dark: self::flag('galbe_data_uri', $options, 'dark'),
            print: self::flag('galbe_data_uri', $options, 'print'),
        ));
    }

    /**
     * @param array<mixed> $options
     * @param list<string> $names
     */
    private static function checkNames(string $function, array $options, array $names): void
    {
        foreach (array_keys($options) as $name) {
            if (!\in_array($name, $names, true)) {
                throw new \InvalidArgumentException(\sprintf('Unknown option "%s" for %s(), expected one of: %s.', $name, $function, implode(', ', $names)));
            }
        }
    }

    /**
     * @param array<mixed> $options
     */
    private static function size(string $function, array $options): Size
    {
        return Size::from(self::choice($function, $options, 'size', array_column(Size::cases(), 'value'), Size::Standard->value));
    }

    /**
     * @param array<mixed> $options
     */
    private static function flag(string $function, array $options, string $name): bool
    {
        $value = $options[$name] ?? false;
        if (!\is_bool($value)) {
            throw new \InvalidArgumentException(\sprintf('Invalid value %s for the option "%s" of %s(), expected true or false.', self::describe($value), $name, $function));
        }

        return $value;
    }

    /**
     * @param array<mixed> $options
     * @param list<string> $choices
     */
    private static function choice(string $function, array $options, string $name, array $choices, string $default): string
    {
        $value = $options[$name] ?? $default;
        if (!\is_string($value) || !\in_array($value, $choices, true)) {
            throw new \InvalidArgumentException(\sprintf('Invalid value %s for the option "%s" of %s(), expected one of: %s.', self::describe($value), $name, $function, implode(', ', $choices)));
        }

        return $value;
    }

    private static function describe(mixed $value): string
    {
        return \is_scalar($value) ? var_export($value, true) : get_debug_type($value);
    }
}
