<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/images/logo-dark.svg">
        <img src="docs/images/logo.svg" alt="Galbe" width="260">
    </picture>
</p>

# Galbe

Graphiques SVG légers pour Symfony et Twig, générés côté serveur, sans build ni dépendance JavaScript.

> Projet en cours de développement : les 6 types de graphiques, les 3 thèmes, l'export et l'interaction sont disponibles.

![Chiffre d'affaires 2026](docs/images/exemples/barres.svg)

```php
$chart = Chart::bar('Chiffre d\'affaires 2026')
    ->labels(['T1', 'T2', 'T3', 'T4'])
    ->series('Vente', [70000, 84000, 86000, 110000])
    ->series('Service', [40000, 50000, 54000, 64000])
    ->format(Format::currency('EUR', compact: true));
```

```twig
{{ galbe(chart) }}
```

- **Six types** : barres verticales et horizontales, courbes, donut, sparkline, progression
- **Trois thèmes**, en clair et en sombre, avec des couleurs modifiables en CSS
- **Accessible** : un tableau de données équivalent accompagne chaque graphique
- **Export** en SVG pour les PDF, avec une version en noir et blanc
- **JavaScript facultatif** : moins de 5 Ko compressé, pour le tooltip et le clavier

## Installation

PHP 8.2 ou plus avec l'extension `intl`, Symfony 7.4 ou 8.x.

```bash
composer require imamx95/galbe
```

```twig
<link rel="stylesheet" href="{{ asset('bundles/galbe/galbe.css') }}">
<script src="{{ asset('bundles/galbe/galbe.js') }}" defer></script> {# facultatif #}
```

Galbe n'est pas encore sur Packagist : voir [Installation](docs/INSTALLATION.md) pour l'installer d'ici là, faire un premier graphique et régler les problèmes courants.

## Utilisation

Un exemple illustré par type se trouve dans [Exemples](docs/EXEMPLES.md).

| Type | Création |
|---|---|
| Barres verticales, groupées ou empilées | `Chart::bar()`, `stacked()` |
| Barres horizontales | `Chart::horizontalBar()` |
| Courbes | `Chart::line()`, `area()`, `smooth()`, `compareTo()`, `startAt()` |
| Donut | `Chart::donut()`, `centerLabel()` |
| Sparkline | `Chart::sparkline()` ou `galbe_sparkline([42, 48, 53], 'CA mensuel')` |
| Progression | `Chart::progress()` ou `galbe_progress(695, 750, 'Objectif annuel')` |

Options de `galbe()` : `size` (`compact` pour les emplacements étroits et les mobiles, `standard` ou `large`) et `table: 'visible'` pour montrer le tableau de données.

`highlight(2)` met en avant la troisième valeur d'un graphique et atténue les autres.

## Thèmes

```yaml
# config/packages/galbe.yaml
galbe:
    theme: brand # brand, editorial ou soft
    mode: light # light, dark ou auto (préférence système)
```

`->theme(Theme::Soft)` change le thème d'un seul graphique. Les couleurs se personnalisent aussi en CSS :

```css
.galbe { --galbe-series-1: #7a1fa2; }
```

## Export et PDF

```twig
<img src="{{ galbe_data_uri(chart, { print: true }) }}" alt="{{ chart.title }}">
```

Options facultatives : `size`, `dark` et `print` (noir et blanc, avec hachures). En PHP :

```php
use Imamx95\Galbe\ChartRenderer;
use Imamx95\Galbe\Render\RenderOptions;

// $renderer est le service ChartRenderer, injecté dans un contrôleur ou un service
$svg = $renderer->toSvg($chart, new RenderOptions(print: true));
```

Pour un PDF créé avec Edge ou Chrome, `galbe(chart)` suffit. Pour garder un titre et son graphique sur la même page, les placer dans un bloc avec `break-inside: avoid`.

Avec Dompdf, toujours passer par une image en data URI.

## Développement

```bash
composer install
composer cs:fix
composer qa
composer demo # http://localhost:8000
composer docs # redessine les images des exemples
```

## Documentation

| Document | Contenu |
|---|---|
| [Installation](docs/INSTALLATION.md) | Installer, configurer, problèmes courants |
| [Exemples](docs/EXEMPLES.md) | Un exemple illustré par type |
| [Cahier des charges](docs/CAHIER-DES-CHARGES.md) | Périmètre, règles, cas limites |
| [Roadmap](docs/ROADMAP.md) | Étapes et versions |
| [Plan de travail](docs/PLAN.md) | Tâches à cocher |
| [API publique](docs/API.md) | Signatures et comportements validés |
| [Décisions](docs/DECISIONS.md) | Choix et résultats de l'essai PDF |

## Licence

[MIT](LICENSE)
