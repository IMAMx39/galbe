<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Model;

/**
 * Barres verticales, simples ou groupées. À créer avec Chart::bar().
 */
final readonly class BarChart implements ChartInterface
{
    private const MAX_SERIES = 6;

    /**
     * @internal
     *
     * @param list<string> $labels
     * @param list<Series> $series
     *
     * @throws InvalidChartException
     */
    public function __construct(
        public string $title,
        public array $labels = [],
        public array $series = [],
    ) {
        if ('' === trim($title)) {
            throw new InvalidChartException('Le titre d\'un graphique est obligatoire : il sert de nom accessible.');
        }
    }

    /**
     * Remplace les libellés de l'axe horizontal. Les clés du tableau sont ignorées.
     *
     * @param array<int|string> $labels chaînes ou entiers, par exemple des années
     *
     * @throws InvalidChartException
     */
    public function labels(array $labels): self
    {
        return new self($this->title, Labels::normalize($this->title, $labels), $this->series);
    }

    /**
     * Ajoute une série. Les clés du tableau sont ignorées.
     *
     * @param array<int|float|string|null> $values nombres, chaînes numériques, ou null pour une valeur manquante
     *
     * @throws InvalidChartException
     */
    public function series(string $name, array $values): self
    {
        $added = Series::create($this->title, $name, $values);
        foreach ($this->series as $series) {
            if ($series->name === $name) {
                throw new InvalidChartException(\sprintf('Graphique « %s » : la série « %s » existe déjà.', $this->title, $name));
            }
        }

        return new self($this->title, $this->labels, [...$this->series, $added]);
    }

    public function validate(): void
    {
        if ([] === $this->series) {
            return;
        }

        if (\count($this->series) > self::MAX_SERIES) {
            throw new InvalidChartException(\sprintf('Graphique « %s » : %d séries, %d au maximum pour des barres groupées.', $this->title, \count($this->series), self::MAX_SERIES));
        }

        $first = $this->series[0];
        $length = \count($first->values);
        foreach ($this->series as $series) {
            if (\count($series->values) !== $length) {
                throw new InvalidChartException(\sprintf('Graphique « %s » : la série « %s » a %d valeur(s), la série « %s » en a %d.', $this->title, $series->name, \count($series->values), $first->name, $length));
            }
        }

        // Sans aucune valeur, c'est l'état vide : les libellés ne manquent pas.
        if (0 === $length || ([] === $this->labels && $this->isEmpty())) {
            return;
        }

        if (\count($this->labels) !== $length) {
            throw new InvalidChartException(\sprintf('Graphique « %s » : %d libellé(s) pour %d valeur(s) dans la série « %s ».', $this->title, \count($this->labels), $length, $first->name));
        }
    }

    public function isEmpty(): bool
    {
        foreach ($this->series as $series) {
            if (!$series->isEmpty()) {
                return false;
            }
        }

        return true;
    }
}
