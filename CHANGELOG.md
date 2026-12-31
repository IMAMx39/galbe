# Journal des modifications

## Non publié

## 0.1.0 - 2026-12-31

Première version publique.

- Logo
- `title()` sur `ChartInterface`, pour lire le titre de n'importe quel graphique
- `Chart::progress()`, `galbe_progress()` et `startAt()` acceptent les nombres en texte, comme `series()`
- `area(false)` et `smooth(false)` retirent l'aire et le lissage du thème
- Classes et variables CSS garanties, dans `docs/API.md`
- Documentation : installation et un exemple illustré par type, vérifiés par les tests
- Documentation : choisir la taille, afficher sur ordinateur et mobile, totaux des barres empilées
- Site de démo `galbe-lab`, dans un dépôt séparé, pas encore en ligne

## 0.0.4 - 2026-12-31

- Initialisation du bundle et de sa configuration `galbe.theme`
- Cahier des charges, roadmap, plan et proposition d'API
- Essai PDF sur Chrome, wkhtmltopdf et Dompdf
- Thèmes renommés en anglais dans le code et la configuration : `brand`, `editorial`, `soft`
- API publique validée (décisions D-009 à D-024)
- Extension PHP `intl` et `symfony/translation-contracts` requis
- Licence MIT
- Modèle des barres verticales : `Chart::bar()`, séries, libellés et validation des données
- Échelle linéaire et graduations rondes, avec valeurs négatives, égales ou nulles
- Échelle de catégories, divisible pour les barres groupées
- Formats de nombres, pourcentages, devises (compactes ou non) et dates selon la locale
- Mise en page : marges, largeur estimée des textes, libellés tronqués ou affichés un sur N, légende
- Écriture SVG et HTML avec échappement systématique
- Thèmes : couleurs et options de forme, `theme()` et thèmes personnalisés avec `ThemeInterface`
- Rendu SVG des barres verticales simples et groupées, en trois tailles
- État vide, avec `emptyMessage()`
- Accessibilité : titre, `description()` et tableau de données équivalent
- Fonction Twig `galbe()`, feuille de style du bundle et traductions en français et en anglais
- Page de démonstration locale : `composer demo`
- Barres empilées avec total : `stacked()`
- Courbes : plusieurs séries, trous, `compareTo()`, `area()`, `smooth()` et `startAt()`
- Barres horizontales : `Chart::horizontalBar()`
- Donut avec total au centre : `Chart::donut()` et `centerLabel()`
- Regroupement dans « Autres » au-delà de 6 parts ou séries empilées
- Sparkline et progression : `Chart::sparkline()`, `Chart::progress()`, `galbe_sparkline()` et `galbe_progress()`
- État vide annoncé aux lecteurs d'écran
- Palettes de 6 couleurs vérifiées pour le contraste et le daltonisme
- Mise en avant d'une valeur : `highlight()`
- Pistes de fond des barres dans le thème Doux
- Versions sombres des trois thèmes, avec `galbe.mode` : `light`, `dark` ou `auto`
- Export autonome : service `ChartRenderer`, `toSvg()`, `toDataUri()` et `galbe_data_uri()`
- Variante impression en noir et blanc : `new RenderOptions(print: true)`
- Options `size`, `dark` et `print` de `galbe_data_uri()`, et version sombre des thèmes personnalisés
- Script facultatif `galbe.js` : tooltip à la souris, au toucher et au clavier, repère vertical sur les courbes, compatible avec Turbo
