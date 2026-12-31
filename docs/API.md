# API publique

Statut : **validée le 31/12/2026**. Disponible à ce jour : les 6 types, avec `galbe()`, `galbe_sparkline()` et `galbe_progress()`. Sont aussi disponibles `highlight()`, les versions sombres, l'export et la variante impression. Le script facultatif `galbe.js` ajoute l'interaction. Tout changement demande un accord et une ligne dans `docs/DECISIONS.md`.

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
- Toutes ces classes implémentent `ChartInterface`, le type à utiliser pour recevoir un graphique quelconque. Cette interface n'est pas destinée à être implémentée par les applications. `title()` y donne le titre de n'importe quel graphique (D-059).
- Objet immuable : chaque méthode renvoie une copie.
- Le titre est obligatoire, car il sert de nom accessible.
- Les libellés sont des chaînes ou des entiers, par exemple `[2025, 2026]` (D-027). Un nom de série est une chaîne : s'il vient d'une clé de tableau, écrire `(string) $name`, car PHP change la clé `'2026'` en entier.
- `null` dans une série signifie « valeur manquante ».
- Sans `theme()`, le thème de la configuration s'applique.

| Constructeur | Classe renvoyée | Options propres |
|---|---|---|
| `Chart::line()` | `LineChart` | `area()`, `smooth()`, `compareTo()`, `startAt()` |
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

Toutes ces exceptions sont des `InvalidChartException`, dans `Imamx95\Galbe\Model`. Le message cite le titre du graphique et, s'il y en a une, la série concernée (D-026).

Au-delà de 6 séries, le regroupement dans « Autres » ne concerne que le donut et les barres empilées. Pour les courbes et les barres groupées, une exception est levée (D-015).

## Thèmes

`theme()` accepte un `ThemeInterface`. L'enum `Theme` l'implémente et fournit les thèmes du bundle ; une application peut fournir le sien (D-014).

| Nom d'usage | Enum | Configuration |
|---|---|---|
| Marque (défaut) | `Theme::Brand` | `brand` |
| Éditorial | `Theme::Editorial` | `editorial` |
| Doux | `Theme::Soft` | `soft` |

Un thème personnalisé renvoie une `ThemeDefinition` : couleurs en `#rrggbb` et options de forme. Utiliser des arguments nommés, car des options peuvent s'ajouter.

```php
final class MyTheme implements ThemeInterface
{
    public function definition(): ThemeDefinition
    {
        return new ThemeDefinition(
            background: '#FFFFFF',
            text: '#1A1A1A',
            mutedText: '#5A5A5A',
            grid: '#E0E0E0',
            baseline: '#1A1A1A',
            series: ['#0057B8', '#00856F'],
            barRadius: 2.0,
            dark: new ThemeDefinition( // facultatif : couleurs de la version sombre
                background: '#121212',
                text: '#F2F2F2',
                mutedText: '#B0B0B0',
                grid: '#333333',
                baseline: '#F2F2F2',
                series: ['#7FB2FF', '#4FD1B5'],
            ),
        );
    }
}
```

## Afficher

```twig
{{ galbe(chart) }}
{{ galbe(chart, { size: 'compact' }) }}
{{ galbe_sparkline([42, 48, 45, 53], 'CA mensuel') }}
{{ galbe_progress(695, 750, 'Objectif annuel') }}
```

- `galbe()` accepte aussi les objets sparkline et progression.
- `galbe_sparkline()` et `galbe_progress()` sont des raccourcis qui créent ces mêmes objets.
- Ces raccourcis n'ont pas d'options. Pour choisir une taille, un format ou un thème, créer l'objet et passer par `galbe()`.
- Une option inconnue lève une exception.
- La taille se choisit selon la largeur de l'emplacement : voir [Installation](INSTALLATION.md#4-choisir-la-taille).

## Interaction

```twig
<script src="{{ asset('bundles/galbe/galbe.js') }}" defer></script>
```

- Script facultatif, sans option ni fonction publique. Il ne montre que des textes déjà présents dans le tableau de données (D-050).
- Souris et toucher : tooltip, avec un repère vertical sur les courbes.
- Clavier : Tab pour atteindre un graphique, flèches, Début et Fin pour changer de valeur, Échap pour fermer.
- Les attributs `data-galbe*` du SVG sont internes et peuvent changer (D-051).

## Exporter

Tous les types s'exportent, sparkline et progression comprises (D-013).

```twig
<img src="{{ galbe_data_uri(chart) }}" alt="{{ chart.title }}">
<img src="{{ galbe_data_uri(chart, { size: 'compact', print: true }) }}" alt="{{ chart.title }}">
```

Les options sont `size`, `dark` et `print`.

En PHP, injecter le service `Imamx95\Galbe\ChartRenderer` : `$renderer->toSvg($chart, $options)` et `$renderer->toDataUri($chart, $options)`. Le second argument, facultatif, est un objet `RenderOptions` qui porte la taille, la version sombre et la variante impression (D-016).

## Configuration

```yaml
# config/packages/galbe.yaml
galbe:
    theme: brand # brand, editorial ou soft
    mode: light # light, dark ou auto (préférence système)
```

`mode` choisit la version claire ou sombre à l'écran (D-017). En `auto`, il faut un navigateur de mai 2024 ou plus récent (D-045).

## HTML et CSS

Seuls ces éléments sont garantis (D-058). Le reste du HTML et du SVG est interne et peut changer.

| Élément | Rôle |
|---|---|
| `.galbe` | Conteneur de chaque graphique, où redéfinir les variables |
| `.galbe-auto` | Ajoutée avec `mode: auto` ; suit la propriété CSS `color-scheme` |
| `--galbe-background`, `--galbe-text`, `--galbe-muted-text`, `--galbe-grid`, `--galbe-baseline` | Couleurs du thème |
| `--galbe-series-1` à `--galbe-series-6` | Couleurs des séries |
| `--galbe-font` | Police |
| `bundles/galbe/galbe.css`, `bundles/galbe/galbe.js` | Fichiers à charger |

## Signatures

| Sujet | Signature |
|---|---|
| Sparkline | `Chart::sparkline(string $title, array $values)` |
| Progression | `Chart::progress(string $title, int\|float\|string $value, int\|float\|string $target)` |
| Aire et lissage | `area(bool $area = true)`, `smooth(bool $smooth = true)` : sans appel, le thème décide ; `false` les retire (D-057) |
| Mise en avant | `highlight(int $index)` : par position, car un libellé peut être en double |
| Comparaison | `compareTo(string $name, array $values)` : une seule par graphique |
| Donut | Une seule série ; une deuxième lève une exception |
| Lecture | Propriétés publiques `readonly`, par exemple `$chart->title`, et `title()` sur `ChartInterface` |
| Options de rendu | `new RenderOptions(size: Size::Compact, dark: false, print: false)` |
| Formats | `Format::currency()`, `Format::number()`, `Format::percent()`, `Format::date()` |

Une chaîne numérique, comme celles que Doctrine renvoie pour un `decimal`, est convertie en nombre. Toute autre chaîne est refusée à l'appel (D-019). La règle vaut pour les séries, la sparkline, la progression et `startAt()` (D-056).

## Cas limites

Décision D-021.

| Cas | Comportement |
|---|---|
| Titre ou nom de série vide | Exception à l'appel |
| Noms de séries en double, comparaison comprise | Exception à l'appel |
| Tableau à clés non consécutives | Clés ignorées, ordre conservé |
| Courbe ou barres avec des valeurs mais sans libellés | Exception à l'affichage |
| Une série entièrement `null` | Aucun tracé ; la série reste dans la légende et le tableau |
| Toutes les séries entièrement `null` | État vide |
| `null` dans un empilement | Segment absent ; total des valeurs connues, signalé comme partiel |
| Totaux d'un empilement trop larges pour leur colonne | Aucun total écrit au-dessus des barres |
| Empilement mêlant positifs et négatifs | Positifs au-dessus de zéro, négatifs en dessous ; le total affiché est la somme nette |
| `null` dans un donut | Exception à l'affichage, car les pourcentages seraient faux |
| Donut de total nul | État vide |
| Donut à une seule part | Anneau complet, 100 % |
| Part de donut égale à zéro | Aucun arc, mais présente dans la légende |
| Plus de 6 parts ou séries empilées | Les 5 plus grandes gardent leur ordre, le reste devient « Autres » ; 6 couleurs au total |
| Objectif de progression nul ou négatif | Exception à l'appel |
| Progression au-delà de 100 % | Barre pleine, pourcentage réel affiché |
| Valeur de progression négative | Barre vide, valeur et pourcentage réels affichés |
| `highlight()` hors des positions existantes | Exception à l'appel si négatif, à l'affichage sinon |
| Thème Éditorial sans `highlight()` | Palette normale, rien n'est grisé |
| `highlight()` avec plusieurs séries | La position désigne une catégorie ; les autres sont atténuées et gardent leur couleur |

## Autres options

Décision D-022.

| Sujet | Règle |
|---|---|
| Description | `description(string $text)`, facultative, sur tous les types |
| État vide | `emptyMessage(string $text)` sur tous les types ; par défaut, un message traduit par le bundle |
| Tableau visible | Option d'affichage : `{{ galbe(chart, { table: 'visible' }) }}`, masqué visuellement par défaut |
| Départ d'axe | `startAt(int\|float\|string $value)` sur `LineChart` seulement ; exception à l'affichage si une valeur est plus basse |

## Formats, mode sombre et traduction

| Sujet | Règle |
|---|---|
| Pourcentage | `Format::percent()` attend une fraction, comme `intl` : `0.25` donne 25 % |
| Dates | Elles concernent les libellés, pas les valeurs : `labels([$date1, $date2], Format::date('MMM y'))` |
| Décimales | Paramètre facultatif `decimals` sur `number()`, `percent()` et `currency()`. Par défaut : 2 au plus pour `number()`, 0 pour `percent()`, celles de la devise pour `currency()`, 1 au plus en compact |
| Classes | `number()`, `percent()` et `currency()` renvoient un `NumberFormat`, attendu par `format()` ; `date()` renvoie un `DateFormat`, attendu par `labels()` |
| Motif de date | Syntaxe ICU (`MMM y`), différente de celle de `date()` en PHP |
| Locale | Celle de la page : la locale par défaut de PHP, réglée par Symfony |
| Mode sombre par défaut | `light`, pour ne rien changer sans demande explicite |
| Mode `auto` et export | Un fichier ne connaît pas la préférence système : export clair, sauf `dark: true` |
| Traduction | Par `symfony/translation-contracts` ; français et anglais fournis (D-023) |
