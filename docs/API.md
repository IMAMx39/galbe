# API proposée

Statut : **principes validés, signatures à confirmer** (voir la fin du document). L'étape 1 ne commence pas avant. Rien n'est encore codé.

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

- Les noms de l'API sont en anglais (D-009).
- `Chart` est le seul point d'entrée. Chaque constructeur renvoie une classe propre au type, qui n'expose que ses options (D-010).
- Toutes ces classes implémentent `ChartInterface`, le type à utiliser pour recevoir un graphique quelconque. Cette interface n'est pas destinée à être implémentée par les applications.
- Objet immuable : chaque méthode renvoie une copie.
- Le titre est obligatoire, car il sert de nom accessible.
- `null` dans une série signifie « valeur manquante ».
- Sans `theme()`, le thème de la configuration s'applique.

| Constructeur | Classe renvoyée | Options propres |
|---|---|---|
| `Chart::line()` | `LineChart` | `area()`, `smooth()`, `compareTo()` |
| `Chart::bar()` | `BarChart` | `stacked()` |
| `Chart::horizontalBar()` | `HorizontalBarChart` | Aucune |
| `Chart::donut()` | `DonutChart` | `centerLabel()` |
| `Chart::sparkline()` | `SparklineChart` | Aucune |
| `Chart::progress()` | `ProgressChart` | Aucune |

`highlight()` met une valeur en avant. Elle existe sur les courbes, les barres verticales et horizontales, et le donut (D-012).

```php
Chart::bar('CA')->stacked();      // BarChart
Chart::donut('Parts')->stacked(); // méthode inexistante, signalée par PHPStan
```

## Validation

En deux temps (D-011), l'ordre des appels reste libre :

| Moment | Vérification |
|---|---|
| À l'appel | Chaque valeur prise seule, par exemple `NAN` ou `INF` |
| À l'affichage ou à l'export | Cohérence de l'ensemble : longueurs des séries et des libellés |

```php
Chart::bar('CA')->series('Vente', [70, NAN]);                // exception à l'appel
Chart::bar('CA')->series('Vente', [70, 84])->labels(['T1']); // exception à l'affichage
```

Le message d'erreur cite le titre du graphique et le nom de la série.

Au-delà de 6 séries, le regroupement dans « Autres » ne concerne que le donut et les barres empilées. Pour les courbes et les barres groupées, une exception est levée (D-015).

## Thèmes

`theme()` accepte un `ThemeInterface`. L'enum `Theme` l'implémente et fournit les thèmes du bundle ; une application peut fournir le sien (D-014).

| Nom d'usage | Enum | Configuration |
|---|---|---|
| Marque (défaut) | `Theme::Brand` | `brand` |
| Éditorial | `Theme::Editorial` | `editorial` |
| Doux | `Theme::Soft` | `soft` |

Le contenu de `ThemeInterface` sera défini avec la tâche G-107.

## Afficher

```twig
{{ galbe(chart) }}
{{ galbe(chart, { size: 'compact' }) }}
{{ galbe_sparkline([42, 48, 45, 53], 'CA mensuel') }}
{{ galbe_progress(695, 750, 'Objectif annuel') }}
```

- `galbe()` accepte aussi les objets sparkline et progression.
- `galbe_sparkline()` et `galbe_progress()` sont des raccourcis qui créent ces mêmes objets.
- Une option inconnue lève une exception.

## Exporter

Tous les types s'exportent, sparkline et progression comprises (D-013).

```twig
<img src="{{ galbe_data_uri(chart) }}" alt="{{ chart.title }}">
```

En PHP : `$renderer->toSvg($chart, $options)` et `$renderer->toDataUri($chart, $options)`. Le second argument, facultatif, est un objet `RenderOptions` qui porte la taille, la version sombre et la variante impression (D-016).

## Configuration

```yaml
# config/packages/galbe.yaml
galbe:
    theme: brand # brand, editorial ou soft
```

## Reste à confirmer

### Signatures proposées

| Sujet | Proposition |
|---|---|
| Sparkline | `Chart::sparkline(string $title, array $values)` |
| Progression | `Chart::progress(string $title, int\|float $value, int\|float $target)` |
| Mise en avant | `highlight(int $index)` : par position, car un libellé peut être en double |
| Comparaison | `compareTo(string $name, array $values)` : une seule par graphique |
| Donut | Une seule série ; une deuxième lève une exception |
| Lecture | Propriétés publiques `readonly`, par exemple `$chart->title` |
| Options de rendu | `new RenderOptions(size: Size::Compact, dark: false, print: false)` |
| Formats | `Format::number()`, `Format::percent()` et `Format::date()`, en plus de `Format::currency()` ; paramètres à définir |

### Questions ouvertes

1. Mode sombre à l'écran : préférence système, classe CSS ou configuration ?
2. `ext-intl` : l'exiger dans `composer.json` pour les formats selon la locale ?
3. Méthodes pour la description, le message d'état vide, le tableau visible et le départ d'axe hors zéro.
4. Chaînes numériques, renvoyées par Doctrine pour les `decimal` : converties ou refusées ?
5. Comportement pour : série entièrement `null`, `null` dans un empilement ou un donut, donut de total nul, empilement mêlant positifs et négatifs, objectif de progression nul ou négatif, dépassement de 100 %, noms de séries en double, titre vide.
