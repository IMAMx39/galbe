<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Type commun à tous les graphiques.
 *
 * Sert à recevoir un graphique quelconque. Les applications ne doivent pas
 * l'implémenter : des méthodes peuvent s'y ajouter.
 */
interface ChartInterface
{
    /**
     * Vérifie la cohérence de l'ensemble, juste avant l'affichage ou l'export.
     *
     * @internal
     *
     * @throws InvalidChartException
     */
    public function validate(): void;

    /**
     * Indique qu'il n'y a aucune valeur à tracer.
     *
     * @internal
     */
    public function isEmpty(): bool;
}
