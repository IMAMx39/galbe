# API proposée

Statut : **à valider avant l'étape 1**. Rien n'est encore codé.

## Construire un graphique

```php
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\Format;
use Imamx95\Galbe\Theme\Theme;

$chart = Chart::bar('Chiffre d\'affaires 2026')
    ->labels(['T1', 'T2', 'T3', 'T4'])
    ->series('Vente', [70, 84, 86, 110])
    ->series('Service', [40, 50, 54, 64])
    ->stacked()
    ->format(Format::currency('EUR', compact: true))
    ->theme(Theme::Editorial);
```

- Objet immuable : chaque méthode renvoie une copie.
- Le titre est obligatoire, car il sert de nom accessible.
- `null` dans une série signifie « valeur manquante ».
- Sans `theme()`, le thème de la configuration s'applique.

| Constructeur | Options propres |
|---|---|
| `Chart::line()` | `area()`, `smooth()`, `compareTo()` |
| `Chart::bar()` | `stacked()` |
| `Chart::horizontalBar()` | `highlight()` |
| `Chart::donut()` | `centerLabel()` |

## Afficher

```twig
{{ galbe(chart) }}
{{ galbe(chart, { size: 'compact' }) }}
{{ galbe_sparkline([42, 48, 45, 53], 'CA mensuel') }}
{{ galbe_progress(695, 750, 'Objectif annuel') }}
```

## Exporter

```twig
<img src="{{ galbe_data_uri(chart) }}" alt="{{ chart.title }}">
```

En PHP : `$renderer->toSvg($chart)` et `$renderer->toDataUri($chart)`.

## Configuration

```yaml
# config/packages/galbe.yaml
galbe:
    theme: marque # marque, editorial ou doux
```

## Points à trancher

1. Noms de méthodes en anglais (proposé, comme Symfony) ou en français ?
2. Une seule classe `Chart` (proposé, plus simple à découvrir) ou une classe par type, qui interdit une option sans rapport comme `stacked()` sur un donut ?
3. Longueurs de séries et de libellés vérifiées à l'affichage (proposé, l'ordre des appels reste libre) ou à chaque appel ?
