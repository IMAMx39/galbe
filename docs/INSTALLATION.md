# Installation

## Prérequis

- PHP 8.2 ou plus, avec l'extension `intl`
- Symfony 7.4 ou 8.x, avec Twig

Ni Node, ni étape de build.

## 1. Installer le bundle

```bash
composer require imamx95/galbe
```

Avec Symfony Flex, le bundle s'enregistre tout seul. Sinon, ajouter cette ligne à `config/bundles.php` :

```php
return [
    // ...
    Imamx95\Galbe\GalbeBundle::class => ['all' => true],
];
```

## 2. Ajouter la feuille de style

Dans le `<head>` du gabarit de base :

```twig
<link rel="stylesheet" href="{{ asset('bundles/galbe/galbe.css') }}">
```

Elle est nécessaire : sans elle, le tableau de données destiné aux lecteurs d'écran s'affiche sous chaque graphique.

Le script est facultatif. Il ajoute le tooltip, le repère des courbes et la navigation au clavier :

```twig
<script src="{{ asset('bundles/galbe/galbe.js') }}" defer></script>
```

## 3. Afficher un graphique

```php
// src/Controller/ReportController.php
namespace App\Controller;

use Imamx95\Galbe\Model\Chart;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ReportController extends AbstractController
{
    #[Route('/rapport', name: 'report')]
    public function index(): Response
    {
        $chart = Chart::bar('Ventes 2026')
            ->labels(['T1', 'T2', 'T3', 'T4'])
            ->series('Ventes', [70, 84, 86, 110]);

        return $this->render('report/index.html.twig', ['chart' => $chart]);
    }
}
```

```twig
{# templates/report/index.html.twig #}
<h2>{{ chart.title }}</h2>
{{ galbe(chart) }}
```

Le titre n'est pas écrit dans le graphique : il sert de nom aux lecteurs d'écran. L'afficher dans la page, comme ici.

Un exemple par type se trouve dans [Exemples](EXEMPLES.md).

## 4. Choisir la taille

Un graphique occupe toute la largeur de son emplacement, et son texte grandit ou rétrécit avec lui. Choisir la taille selon la largeur de l'emplacement, pas celle de l'écran :

| Largeur de l'emplacement | Taille |
|---|---|
| Moins de 480 px : mobile, colonne étroite | `compact` |
| De 600 à 850 px | `standard` (par défaut) |
| Plus de 850 px : pleine largeur | `large` |

Entre 480 et 600 px, aucune taille n'est idéale : le texte est un peu grand en `compact`, un peu petit en `standard`. Si possible, élargir la colonne.

Le serveur ne connaît pas la largeur de l'écran. Pour un graphique large sur ordinateur et lisible sur mobile, écrire les deux tailles et n'en montrer qu'une :

```twig
<div class="chart-wide">{{ galbe(chart, { size: 'large' }) }}</div>
<div class="chart-narrow">{{ galbe(chart, { size: 'compact' }) }}</div>
```

```css
.chart-narrow { display: none; }

@media (max-width: 60rem) {
    .chart-wide { display: none; }
    .chart-narrow { display: block; }
}
```

Avec `display: none`, les lecteurs d'écran ne lisent que la version affichée.

## 5. Configurer (facultatif)

```yaml
# config/packages/galbe.yaml
galbe:
    theme: brand # brand, editorial ou soft
    mode: light # light, dark ou auto (préférence système)
```

Si le site a son propre bouton clair ou sombre, choisir `mode: auto` et faire suivre ce choix en CSS :

```css
:root[data-theme='light'] .galbe-auto { color-scheme: light; }
:root[data-theme='dark'] .galbe-auto { color-scheme: dark; }
```

Pour utiliser les couleurs du site :

```css
.galbe {
    --galbe-series-1: #0f766e;
    --galbe-series-2: #e8a33d;
}
```

Les variables sont `--galbe-background`, `--galbe-text`, `--galbe-muted-text`, `--galbe-grid`, `--galbe-baseline`, `--galbe-font` et `--galbe-series-1` à `--galbe-series-6`. Elles ne changent pas les exports, qui gardent les couleurs du thème.

## En cas de problème

| Ce que l'on voit | Solution |
|---|---|
| Un tableau sous chaque graphique | La feuille de style n'est pas chargée. Si le fichier est introuvable, lancer `php bin/console assets:install` |
| `Unknown "galbe" function` | Le bundle n'est pas dans `config/bundles.php` |
| Pas de tooltip | Le script n'est pas chargé. La sparkline et la progression n'en ont pas |
| Pas de total au-dessus des barres empilées | Un total ne tient pas dans la largeur de sa colonne : choisir `large` ou un format compact, comme `Format::currency('EUR', compact: true)` |
| Nombres ou dates dans la mauvaise langue | Les formats suivent la langue de la page : vérifier `default_locale` ou la locale de la requête |
| Textes trop petits ou trop grands | [Choisir la taille](#4-choisir-la-taille) selon la largeur de l'emplacement |
| `InvalidChartException` | Le message cite le graphique, la série et la valeur en cause |
