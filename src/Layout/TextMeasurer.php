<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Layout;

/**
 * Estimates the width of a text without knowing the font used by the browser.
 *
 * Widths are those of a common sans-serif font, plus a safety margin.
 *
 * @internal
 */
final class TextMeasurer
{
    private const SAFETY = 1.1;
    private const ELLIPSIS = '…';

    private function __construct()
    {
    }

    public static function width(string $text, float $fontSize): float
    {
        $width = 0.0;
        foreach (self::characters($text) as $character) {
            $width += self::ratio($character);
        }

        return $width * $fontSize * self::SAFETY;
    }

    /**
     * Shortens a text that is too wide. An emoji or an accented letter is never cut in two.
     */
    public static function truncate(string $text, float $maxWidth, float $fontSize): string
    {
        if (self::width($text, $fontSize) <= $maxWidth) {
            return $text;
        }

        $kept = '';
        $width = self::width(self::ELLIPSIS, $fontSize);
        foreach (self::graphemes($text) as $grapheme) {
            $width += self::width($grapheme, $fontSize);
            if ($width > $maxWidth) {
                break;
            }
            $kept .= $grapheme;
        }

        return rtrim($kept).self::ELLIPSIS;
    }

    private static function ratio(string $character): float
    {
        return match (1) {
            preg_match('/^[\p{Mn}\p{Me}\p{Cf}]$/u', $character) => 0.0,
            preg_match('/^[ijl.,:;\'’|! \x{00A0}\x{202F}íìîï]$/u', $character) => 0.28,
            preg_match('/^[Iftr()\[\]\/\-"°]$/u', $character) => 0.36,
            preg_match('/^[mwMW%@—…€]$/u', $character) => 0.95,
            preg_match('/^[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}\p{So}\x{FF00}-\x{FFEF}]$/u', $character) => 1.05,
            preg_match('/^\p{Lu}$/u', $character) => 0.72,
            default => 0.56,
        };
    }

    /**
     * @return list<string>
     */
    private static function characters(string $text): array
    {
        return self::matches('/./su', $text);
    }

    /**
     * @return list<string>
     */
    private static function graphemes(string $text): array
    {
        return self::matches('/\X/u', $text);
    }

    /**
     * @param non-empty-string $pattern
     *
     * @return list<string>
     */
    private static function matches(string $pattern, string $text): array
    {
        // Invalid bytes are displayed as a replacement character, which must be measured too.
        preg_match_all($pattern, (string) \UConverter::transcode($text, 'UTF-8', 'UTF-8'), $matches);

        return $matches[0];
    }
}
