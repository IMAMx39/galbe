<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Point d'entrée : chaque méthode crée un graphique du type demandé.
 */
final class Chart
{
    private function __construct()
    {
    }

    /**
     * @throws InvalidChartException si le titre est vide
     */
    public static function bar(string $title): BarChart
    {
        return new BarChart($title);
    }
}
