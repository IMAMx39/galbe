# Exemples

Un exemple par type de graphique. L'installation est décrite dans [Installation](INSTALLATION.md), toutes les options dans [API publique](API.md).

Chaque exemple commence par ces lignes :

```php
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\Format;
```

Et s'affiche ainsi, sauf mention contraire :

```twig
{{ galbe(chart) }}
```

## Quel type choisir ?

| Pour montrer | Type |
|---|---|
| Des quantités par période ou par catégorie | [Barres verticales](#barres-verticales) |
| Un classement, ou des libellés longs | [Barres horizontales](#barres-horizontales) |
| Une évolution dans le temps | [Courbe](#courbe) |
| Les parts d'un tout, jusqu'à 6 | [Donut](#donut) |
| Une tendance à côté d'un chiffre | [Sparkline](#sparkline) |
| L'avancement vers un objectif | [Progression](#progression) |

## Barres verticales

![Chiffre d'affaires 2026](images/exemples/barres.svg)

```php
$chart = Chart::bar('Chiffre d\'affaires 2026')
    ->labels(['T1', 'T2', 'T3', 'T4'])
    ->series('Vente', [70000, 84000, 86000, 110000])
    ->series('Service', [40000, 50000, 54000, 64000])
    ->format(Format::currency('EUR', compact: true));
```

`->stacked()` empile les séries et écrit le total, si tous les totaux tiennent dans la largeur de leur colonne :

![Chiffre d'affaires cumulé 2026](images/exemples/barres-empilees.svg)

```php
$chart = Chart::bar('Chiffre d\'affaires cumulé 2026')
    ->labels(['T1', 'T2', 'T3', 'T4'])
    ->series('Vente', [70000, 84000, 86000, 110000])
    ->series('Service', [40000, 50000, 54000, 64000])
    ->stacked()
    ->format(Format::currency('EUR', compact: true));
```

## Barres horizontales

`highlight()` met une valeur en avant. Les positions commencent à zéro.

![Commandes par ville](images/exemples/barres-horizontales.svg)

```php
$chart = Chart::horizontalBar('Commandes par ville')
    ->labels(['Paris', 'Lyon', 'Marseille', 'Lille'])
    ->series('Commandes', [128, 94, 77, 61])
    ->highlight(0);
```

## Courbe

`null` signifie « valeur manquante » : la courbe est coupée. `compareTo()` ajoute une période de référence en pointillés.

![Abonnés par mois](images/exemples/courbe.svg)

```php
$chart = Chart::line('Abonnés par mois')
    ->labels(['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août'])
    ->series('2026', [420, 480, 450, null, 530, 610, 700, 820])
    ->compareTo('2025', [380, 400, 410, 450, 440, 500, 540, 600]);
```

`->area()` remplit l'espace sous la courbe, `->smooth()` l'arrondit et `->startAt(300)` fait commencer l'axe à 300.

## Donut

Le total est calculé. Au-delà de 6 parts, les plus petites sont regroupées dans « Autres ».

![Répartition du chiffre d'affaires](images/exemples/donut.svg)

```php
$chart = Chart::donut('Répartition du chiffre d\'affaires')
    ->labels(['Vente', 'Service', 'Formation'])
    ->series('2026', [350000, 208000, 92000])
    ->format(Format::currency('EUR', compact: true))
    ->centerLabel('en 2026');
```

## Sparkline

Une petite courbe sans axe, à placer dans un texte ou à côté d'un chiffre.

![Ventes mois par mois](images/exemples/sparkline.svg)

```php
$chart = Chart::sparkline('Ventes mois par mois', [42, 48, 45, 53, 61, 58, 70, 82]);
```

Ou directement en Twig :

```twig
<p>Ventes : <strong>82</strong> {{ galbe_sparkline([42, 48, 45, 53, 61, 58, 70, 82], 'Ventes mois par mois') }}</p>
```

## Progression

Le pourcentage est calculé à partir de la valeur et de l'objectif.

![Objectif annuel](images/exemples/progression.svg)

```php
$chart = Chart::progress('Objectif annuel', 695000, 750000)
    ->format(Format::currency('EUR', compact: true));
```

Ou directement en Twig, sans format :

```twig
{{ galbe_progress(695, 750, 'Objectif annuel') }}
```

## Depuis Doctrine

Un montant `decimal` arrive en texte (`'42150.00'`) : il est accepté tel quel. Les dates se passent en libellés, avec leur format.

```php
$sales = $repository->findByYear(2026);

$chart = Chart::bar('Chiffre d\'affaires 2026')
    ->labels(array_map(static fn (Sale $sale) => $sale->month, $sales), Format::date('MMM'))
    ->series('2026', array_map(static fn (Sale $sale) => $sale->amount, $sales))
    ->format(Format::currency('EUR', compact: true));
```

## Dans un PDF ou un e-mail

Pour un PDF créé avec Chrome ou Edge, `galbe(chart)` suffit. Avec Dompdf, passer par une image :

```twig
<img src="{{ galbe_data_uri(chart, { print: true }) }}" alt="{{ chart.title }}">
```

`print: true` dessine en noir et blanc, avec des hachures. Certains logiciels de messagerie n'affichent pas les images SVG.
