<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/images/logo-dark.svg">
        <img src="docs/images/logo.svg" alt="Galbe" width="260">
    </picture>
</p>

# Galbe

Graphiques SVG légers pour Symfony et Twig, générés côté serveur, sans build ni dépendance JavaScript.

> Projet en cours de développement : les 6 types de graphiques, les 3 thèmes, l'export et l'interaction sont disponibles.

## Prérequis

PHP 8.2 ou plus avec l'extension `intl`, Symfony 7.4 ou 8.x.

## Utilisation

```php
use Imamx95\Galbe\Model\Chart;
use Imamx95\Galbe\Model\Format;

$chart = Chart::bar('Chiffre d\'affaires 2026')
    ->labels(['T1', 'T2', 'T3', 'T4'])
    ->series('Vente', [70000, 84000, 86000, 110000])
    ->series('Service', [40000, 50000, null, 64000])
    ->format(Format::currency('EUR', compact: true));
```

```twig
<link rel="stylesheet" href="{{ asset('bundles/galbe/galbe.css') }}">

{{ galbe(chart, { size: 'standard', table: 'visible' }) }}
```

La feuille de style masque visuellement le tableau de données, qui reste lu par les lecteurs d'écran. Choisir `size: 'compact'` pour les emplacements étroits et les mobiles.

Les couleurs se personnalisent en CSS :

```css
.galbe { --galbe-series-1: #7a1fa2; }
```

Le script est facultatif. Il ajoute un tooltip à la souris, au toucher et au clavier, et un repère vertical sur les courbes :

```twig
<script src="{{ asset('bundles/galbe/galbe.js') }}" defer></script>
```

Il pèse moins de 5 Ko compressé, fonctionne avec Turbo et avec une politique de sécurité (CSP) stricte. Sans lui, toutes les valeurs restent dans le tableau de données. La sparkline et la progression n'ont pas de tooltip.

Types disponibles :

| Type | Création |
|---|---|
| Barres verticales, groupées ou empilées | `Chart::bar()`, `stacked()` |
| Barres horizontales | `Chart::horizontalBar()` |
| Courbes | `Chart::line()`, `area()`, `smooth()`, `compareTo()`, `startAt()` |
| Donut | `Chart::donut()`, `centerLabel()` |
| Sparkline | `Chart::sparkline()` ou `galbe_sparkline([42, 48, 53], 'CA mensuel')` |
| Progression | `Chart::progress()` ou `galbe_progress(695, 750, 'Objectif annuel')` |

`highlight(2)` met en avant la troisième valeur d'un graphique et atténue les autres.

## Thèmes

```yaml
# config/packages/galbe.yaml
galbe:
    theme: brand # brand, editorial ou soft
    mode: light # light, dark ou auto (préférence système)
```

`->theme(Theme::Soft)` change le thème d'un seul graphique.

## Export et PDF

```twig
<img src="{{ galbe_data_uri(chart, { print: true }) }}" alt="{{ chart.title }}">
```

Options facultatives : `size`, `dark` et `print` (noir et blanc, avec hachures). En PHP :

```php
use Imamx95\Galbe\ChartRenderer;
use Imamx95\Galbe\Render\RenderOptions;

public function report(ChartRenderer $renderer): Response
{
    $svg = $renderer->toSvg($chart, new RenderOptions(print: true));
}
```

Pour un PDF créé avec Edge ou Chrome, `galbe(chart)` suffit. Pour garder un titre et son graphique sur la même page, les placer dans un bloc avec `break-inside: avoid`.

Avec Dompdf, toujours passer par une image en data URI.

## Développement

```bash
composer install
composer cs:fix
composer qa
composer demo # http://localhost:8000
```

## Documentation

| Document | Contenu |
|---|---|
| [Cahier des charges](docs/CAHIER-DES-CHARGES.md) | Périmètre, règles, cas limites |
| [Roadmap](docs/ROADMAP.md) | Étapes et versions |
| [Plan de travail](docs/PLAN.md) | Tâches à cocher |
| [API publique](docs/API.md) | Signatures et comportements validés |
| [Décisions](docs/DECISIONS.md) | Choix et résultats de l'essai PDF |

## Licence

[MIT](LICENSE)
