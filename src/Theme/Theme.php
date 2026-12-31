<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Theme;

/**
 * Themes provided by the bundle.
 *
 * Any two series colors stay distinct for the most common forms of color
 * blindness, and stand out from the background: ThemeTest checks both.
 */
enum Theme: string implements ThemeInterface
{
    case Brand = 'brand';
    case Editorial = 'editorial';
    case Soft = 'soft';

    public function definition(): ThemeDefinition
    {
        return match ($this) {
            self::Brand => new ThemeDefinition(
                background: '#F5F7FA',
                text: '#0F2D52',
                mutedText: '#56657A',
                grid: '#DCE2EA',
                baseline: '#7F8DA1',
                series: ['#0F2D52', '#00A07A', '#5B8DEF', '#6A3FB5', '#8A5A1C', '#B0306F'],
                barRadius: 4.0,
            ),
            self::Editorial => new ThemeDefinition(
                background: '#FAF6EE',
                text: '#222222',
                mutedText: '#6B645A',
                grid: '#E6DFD2',
                baseline: '#222222',
                series: ['#B3261E', '#222222', '#8C8271', '#3B86CC', '#5F3D94', '#256C55'],
                fontFamily: 'Georgia, "Times New Roman", serif',
                showGrid: false,
                mutesOthers: true,
            ),
            self::Soft => new ThemeDefinition(
                background: '#F4F1FE',
                text: '#2D2359',
                mutedText: '#665D8C',
                grid: '#DFD8F7',
                baseline: '#8A7EB8',
                series: ['#6A4CE2', '#D94F92', '#005D6C', '#2D2359', '#467504', '#A78151'],
                showGrid: false,
                barRadius: 8.0,
                barTrack: true,
                smoothLines: true,
                lineArea: true,
                donutThickness: 0.5,
            ),
        };
    }
}
