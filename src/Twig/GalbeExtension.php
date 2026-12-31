<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Twig;

use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\ChartInterface;
use Imamx95\Galbe\Render\HtmlRenderer;
use Imamx95\Galbe\Render\Messages;
use Imamx95\Galbe\Render\RenderOptions;
use Imamx95\Galbe\Render\Size;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @internal
 */
final class GalbeExtension extends AbstractExtension
{
    private const OPTIONS = ['size', 'table'];
    private const TABLE = ['hidden', 'visible'];

    public function __construct(
        private readonly HtmlRenderer $renderer,
        private readonly ?TranslatorInterface $translator = null,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('galbe', $this->render(...), ['is_safe' => ['html']]),
            new TwigFunction('galbe_sparkline', $this->sparkline(...), ['is_safe' => ['html']]),
            new TwigFunction('galbe_progress', $this->progress(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * @param array<mixed> $options size: compact, standard or large; table: hidden or visible
     *
     * @throws \InvalidArgumentException if an option or its value is unknown
     */
    public function render(ChartInterface $chart, array $options = []): string
    {
        foreach (array_keys($options) as $name) {
            if (!\in_array($name, self::OPTIONS, true)) {
                throw new \InvalidArgumentException(\sprintf('Unknown option "%s" for galbe(), expected one of: %s.', $name, implode(', ', self::OPTIONS)));
            }
        }

        $size = self::choice($options, 'size', array_column(Size::cases(), 'value'), Size::Standard->value);
        $table = self::choice($options, 'table', self::TABLE, 'hidden');

        return $this->renderer->render($chart, new RenderOptions(Size::from($size)), $this->messages(), 'visible' === $table);
    }

    /**
     * @param array<int|float|string|null> $values
     */
    public function sparkline(array $values, string $title): string
    {
        return $this->render(Chart::sparkline($title, $values));
    }

    public function progress(int|float $value, int|float $target, string $title): string
    {
        return $this->render(Chart::progress($title, $value, $target));
    }

    /**
     * @param array<mixed> $options
     * @param list<string> $choices
     */
    private static function choice(array $options, string $name, array $choices, string $default): string
    {
        $value = $options[$name] ?? $default;
        if (!\is_string($value) || !\in_array($value, $choices, true)) {
            throw new \InvalidArgumentException(\sprintf('Invalid value %s for the option "%s" of galbe(), expected one of: %s.', \is_scalar($value) ? var_export($value, true) : get_debug_type($value), $name, implode(', ', $choices)));
        }

        return $value;
    }

    private function messages(): Messages
    {
        $translator = $this->translator;

        return null === $translator
            ? new Messages()
            : Messages::translated(static fn (string $text): string => $translator->trans($text, [], 'galbe'));
    }
}
