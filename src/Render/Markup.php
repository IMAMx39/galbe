<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Writes SVG or HTML elements. Every text and attribute value is escaped here,
 * and nowhere else.
 *
 * Element and attribute names must come from the code, never from the user.
 *
 * @internal
 */
final class Markup
{
    private string $content = '';

    /** @var list<string> */
    private array $open = [];

    /**
     * @param array<string, string|int|float|null> $attributes null leaves the attribute out
     */
    public function start(string $name, array $attributes = []): self
    {
        $this->content .= '<'.$name.self::attributes($attributes).'>';
        $this->open[] = $name;

        return $this;
    }

    public function end(): self
    {
        $name = array_pop($this->open);
        if (null === $name) {
            throw new \LogicException('No element is open.');
        }
        $this->content .= '</'.$name.'>';

        return $this;
    }

    /**
     * Element without content, for SVG only.
     *
     * @param array<string, string|int|float|null> $attributes
     */
    public function empty(string $name, array $attributes = []): self
    {
        $this->content .= '<'.$name.self::attributes($attributes).'/>';

        return $this;
    }

    public function text(string $text): self
    {
        $this->content .= self::escape($text);

        return $this;
    }

    /**
     * Element that only contains text.
     *
     * @param array<string, string|int|float|null> $attributes
     */
    public function element(string $name, string $text, array $attributes = []): self
    {
        return $this->start($name, $attributes)->text($text)->end();
    }

    public function append(self $markup): self
    {
        $this->content .= $markup->toString();

        return $this;
    }

    public function toString(): string
    {
        if ([] !== $this->open) {
            throw new \LogicException(\sprintf('Element "%s" is not closed.', $this->open[\count($this->open) - 1]));
        }

        return $this->content;
    }

    /**
     * Writes a number the same way in every locale, with at most 2 decimals.
     */
    public static function number(int|float $number): string
    {
        $written = number_format($number, 2, '.', '');
        $written = rtrim(rtrim($written, '0'), '.');

        return '-0' === $written ? '0' : $written;
    }

    /**
     * @param array<string, string|int|float|null> $attributes
     */
    private static function attributes(array $attributes): string
    {
        $written = '';
        foreach ($attributes as $name => $value) {
            if (null !== $value) {
                $written .= ' '.$name.'="'.(\is_string($value) ? self::escape($value) : self::number($value)).'"';
            }
        }

        return $written;
    }

    /**
     * Invalid bytes and control characters are replaced: a single one would make the whole SVG unreadable.
     */
    private static function escape(string $text): string
    {
        return htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE | \ENT_DISALLOWED | \ENT_XML1, 'UTF-8');
    }
}
