<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Theme;

/**
 * Themes provided by the bundle.
 *
 * The last three series colors are provisional until the palettes are checked
 * for contrast and color blindness.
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
                baseline: '#8593A6',
                series: ['#0F2D52', '#00A67E', '#5B8DEF', '#8A5CD6', '#B8558C', '#6F7F92'],
                barRadius: 4.0,
            ),
            self::Editorial => new ThemeDefinition(
                background: '#FAF6EE',
                text: '#222222',
                mutedText: '#6B645A',
                grid: '#E6DFD2',
                baseline: '#222222',
                series: ['#B3261E', '#222222', '#8C8271', '#2F6F73', '#6C5B9E', '#5E7A3A'],
                fontFamily: 'Georgia, "Times New Roman", serif',
                showGrid: false,
                mutesOthers: true,
            ),
            self::Soft => new ThemeDefinition(
                background: '#F4F1FE',
                text: '#2D2359',
                mutedText: '#665D8C',
                grid: '#DFD8F7',
                baseline: '#9A8FC4',
                series: ['#6A4CE2', '#D94F92', '#1497A8', '#2D2359', '#5E8C3A', '#8A7FA8'],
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
