# P3 — Première impression : accueil, tableau de bord et Mes cours

> Chantier de présentation visuelle et d'ergonomie. Les pages et données restent rendues par Moodle/Iomad ; Project N améliore leur hiérarchie, leur lisibilité et leur adaptation aux écrans.

## Objectif

Les trois premières pages vues par une personne doivent former un ensemble cohérent, immédiatement compréhensible et simple à parcourir :

1. **Accueil du site** — comprendre où l'on se trouve et repérer les cours ou catégories proposés.
2. **Tableau de bord** — retrouver rapidement les cours suivis et, pour les personnes qui enseignent, les cours dont elles ont la charge.
3. **Mes cours** — parcourir et retrouver l'ensemble des cours avec les filtres et tris natifs.

L'inspiration ergonomique est Chamilo 1.x : sobriété, repères visuels explicites, navigation évidente, faible charge cognitive. Il ne s'agit ni de reproduire son interface ni de remplacer les fonctions Moodle.

## Principes de présentation

- Une hiérarchie visuelle nette : titre de page, sections, intitulés de cours, informations secondaires, actions.
- Des cartes de cours sobres et homogènes, sans indicateurs de progression inventés.
- Des liens d'action visibles et compréhensibles, avec des zones tactiles confortables.
- Une mise en page mobile-first, sans débordement horizontal.
- Des contrastes et états de focus perceptibles ; l'information ne repose pas sur la couleur seule.
- Compatibilité avec le mode sombre natif de Moodle 5.3.
- Pas de police distante ni de Google Fonts.
- Les filtres, tris, blocs, catégories, capacités et règles d'accès restent natifs.

## Périmètre technique de la première tranche

| Page | Base native confirmée | Adaptation Project N |
|---|---|---|
| Accueil | Layout Moodle `frontpage`, page type `site-index`, catalogue et catégories du site | Hiérarchie des titres, cartes de cours et catégories, espacements |
| Tableau de bord | Page personnelle `/my/`, page type `my-index`, cours issus des inscriptions et capacités | Renforcement de la hiérarchie des deux espaces et des cartes existantes |
| Mes cours | `/my/courses.php`, layout `mycourses`, classe de corps `page-mycourses`, page type `my-index` | Présentation du catalogue et des cartes natives, sans remplacer le bloc de cours |

**Point de compatibilité important :** Moodle 5.3 définit explicitement `page-mycourses` sur la page Mes cours, tandis que son `pagetype` est `my-index`, comme le tableau de bord. Les styles de Mes cours doivent donc être ciblés par `body.page-mycourses`, et non par un hypothétique `pagetype-my-courses`. Cette distinction a été vérifiée dans le fork Moodle de référence, fichier `public/my/courses.php`, branche `MOODLE_503_STABLE`.

## État de réalisation

### Première tranche — branche `feature/p3-first-impression-pages`

- [x] Création d'une branche indépendante depuis `main`.
- [x] Première couche SCSS ciblée pour l'accueil du site.
- [x] Première couche SCSS ciblée pour Mes cours, avec sélecteur de page vérifié.
- [x] Renforcement de la hiérarchie visuelle des cartes du tableau de bord.
- [ ] Revue des sélecteurs sur Moodle 4.5, 5.3 et Iomad 4.5/5.2.
- [x] Ajout des trois pages aux audits navigateur axe-core, pour les comptes administrateur et apprenant.\n- [ ] Vérification visuelle réelle à 320, 390, 768 et 1280 CSS px.
- [ ] Vérification du mode sombre, du zoom 200 %, du clavier et des lecteurs d'écran.
- [ ] Tests axe-core et inspection des résultats.
- [ ] Captures comparatives des trois pages avant/après.

Cette première couche de styles est une base de travail, pas une refonte terminée ni une validation d'accessibilité.

## Étapes suivantes

1. Installer la branche dans les environnements de référence et inspecter les DOM réels des trois pages.
2. Corriger les sélecteurs et les écarts Bootstrap/Moodle constatés, sans multiplier les exceptions de version.
3. Ajuster la composition visuelle à partir de captures desktop et mobile.
4. Traiter les états vides, les cours masqués/terminés et les comptes multi-rôles sans modifier les règles métier.
5. Compléter les tests automatisés et manuels avant proposition de fusion.

## Garde-fous

- Aucun remplacement des pages PHP natives ni du bloc `block_myoverview` dans cette première tranche.
- Aucune requête SQL directe pour reconstruire les cours.
- Aucune modification des capacités, inscriptions ou contrôles d'accès.
- Aucun changement des chaînes Moodle existantes pour une simple préférence stylistique.
- Ne pas fusionner dans `main` sans autorisation explicite.
