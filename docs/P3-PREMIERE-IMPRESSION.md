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
- [x] Ajout des trois pages aux audits navigateur axe-core, pour les comptes administrateur et apprenant.
- [ ] Vérification visuelle réelle à 320, 390, 768 et 1280 CSS px.
- [ ] Vérification du mode sombre, du zoom 200 %, du clavier et des lecteurs d'écran.
- [x] Tests axe-core et inspection des résultats : aucune violation bloquante sur les trois pages d'entrée ; les défauts de nommage des filtres `block_myoverview` sont maintenant corrigés plutôt qu'exclus.
- [x] Captures automatisées des trois pages dans l'état courant, en vues apprenant et administrateur, à 390 et 1280 CSS px ; captures sombres supplémentaires sur Moodle 5.3.
- [ ] Revue visuelle manuelle des captures et ajustements éventuels.

Cette première couche de styles est une base de travail, pas une refonte terminée ni une validation d'accessibilité. Les assertions automatisées ajoutées à la deuxième tranche ne sont pas considérées comme réussies avant la fin de la CI.

### Deuxième tranche — composition et navigation cohérentes

- [x] Ajouter un panneau d'orientation sobre à l'accueil, avec des destinations distinctes selon l'état de connexion.
- [x] Ajouter un repère et un retour explicite au tableau de bord sur Mes cours.
- [x] Distinguer réellement Accueil et Tableau de bord dans la navigation globale.
- [x] Ajouter une action explicite « Accéder au cours » dans chaque carte, avec un nom accessible contextualisé par le titre du cours.
- [x] Ajouter les assertions PHPUnit et Playwright sur les quatre destinations et leur état courant.
- [x] Ajouter les assertions navigateur sur les panneaux et la présentation du tableau de bord.
- [x] Activer `enablemycourses` dans les installations CI vierges pour tester la vraie page native plutôt que sa redirection.
- [x] Donner aux panneaux d'orientation un landmark nommé.
- [x] Corriger les rôles des cartes, les séparateurs `br` et le nom accessible des indicateurs de progression.
- [x] Attendre la fin du module AMD de réparation ARIA avant de vérifier les noms des indicateurs dans Playwright.
- [x] Réparer les wrappers des onglets natifs Iomad sans exclure ces défauts des audits.
- [x] Inclure le libellé visible dans le nom accessible des filtres Timeline natifs.
- [x] Corriger les noms accessibles des filtres Regroupement, Tri et Affichage du bloc natif `block_myoverview`, sans remplacer le bloc Moodle.
- [ ] Revue visuelle des rendus sur les quatre plateformes et aux quatre largeurs de référence.
- [x] Restreindre l'injection du tableau de bord aux URL `/my/` et `/my/index.php`, malgré le `pagetype=my-index` partagé par Mes cours.
- [x] Ajouter les réparations ARIA ciblées de la page Mes cours et aligner la source AMD avec son build.

La navigation principale expose maintenant quatre destinations distinctes : Accueil, Tableau de bord, Mes cours et Calendrier. Le profil reste accessible par le menu utilisateur natif de Moodle. Le tableau de bord n'est plus présenté comme une variante de l'accueil : chaque destination possède son propre état courant et son propre lien.

Les panneaux d'orientation n'ajoutent pas de titre de niveau 1 ou 2 : ils complètent les titres natifs sans les dupliquer. Ils ne remplacent ni les cours/catégories de la page d'accueil, ni les filtres de Mes cours, ni les blocs natifs du tableau de bord.


### Résultats détaillés de la CI du 29 décembre 2026

Les workflows qualité et intégration/accessibilité ont terminé avec succès sur le commit `0f17f55d6002dcca3d320c115b9ba018ed9b959c` :
- Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2 : PHPUnit, parcours navigateur et axe-core réussis.
- Les rapports des trois pages d'entrée ne contiennent aucune violation bloquante sur les quatre plateformes.
- Iomad 4.5 et 5.2 signalent néanmoins une violation mineure `aria-allowed-role` sur l'autocomplétion d'administration des entreprises. Elle est identifiée comme dette du code natif Iomad et reste visible dans `platformCoreExclusions` ; elle n'est pas attribuée au thème.
- Les exclusions restantes concernent principalement les templates natifs de l'index des cours et les landmarks des pages d'activités, hors de la refonte des trois pages d'entrée.

Les rapports ne contiennent pas de captures systématiques des pages réussies. Le script CI produit des captures de revue sur les trois pages, pour les comptes administrateur et apprenant, à 390 et 1280 CSS px. Les captures 390 px montrent désormais le viewport réel (et non une capture pleine page où la barre fixe apparaissait artificiellement au milieu du document) ; les captures 1280 px restent en pleine page. Avant chaque capture, le script retire le focus résiduel du menu utilisateur et ferme les infobulles transitoires. Moodle 5.3 produit également des captures sombres en activant temporairement le mécanisme natif `data-bs-theme="dark"` et en vérifiant le token de surface sombre. Cette simulation vérifie le rendu du thème ; elle ne remplace pas un test manuel du sélecteur de mode natif.


### Revue visuelle initiale — 29 décembre 2026

La revue des captures Moodle 5.3 (administrateur et apprenant, 390/1280 px, clair/sombre) fait ressortir les points suivants :

- **Accueil :** le panneau d'orientation est lisible et les cours restent immédiatement repérables. Les actions d'administration visibles sur le compte administrateur sont natives et liées à son mode d'édition.
- **Tableau de bord :** les cartes rapides Project N et le bloc natif block_myoverview présentent les mêmes cours. Les deux surfaces ont des usages potentiellement distincts (accès direct d'un côté, filtres et progression de l'autre), mais leur hiérarchie et leur complémentarité doivent être clarifiées avant de modifier la présentation apprenant ou formateur.
- **État vide :** sur un compte sans cours, le panneau vide Project N répétait le message déjà fourni par block_myoverview. Le renderer ne produit désormais plus ce panneau dans cet état ; le bloc natif reste l'unique source du message vide.
- **Navigation desktop :** la navigation primaire Boost et la barre Project N affichent plusieurs destinations communes. Il faut examiner les nœuds natifs et les possibilités d'extension avant toute suppression CSS, afin de ne pas masquer les liens d'administration ou les entrées ajoutées par les sites.
- **Mode sombre :** les surfaces et cartes restent cohérentes. Les liens de cours sont davantage soulignés dans les rendus sombres ; vérifier qu'il s'agit bien d'un état de lien voulu et homogène, sans affaiblir les repères de lien.

Cette revue visuelle reste partielle : elle porte sur Moodle 5.3 et les captures disponibles, pas sur les quatre plateformes ni sur le zoom 200 %, les lecteurs d'écran ou le sélecteur de mode natif. La nouvelle capture mobile est volontairement limitée au viewport de 390 px pour représenter correctement la navigation fixe.

## Étapes suivantes

1. Vérifier la CI du dernier SHA après neutralisation du focus dans les captures et suppression du panneau vide redondant.
2. Examiner les nouvelles captures du viewport mobile et les captures desktop sur les quatre plateformes.
3. Clarifier la complémentarité entre les cartes rapides Project N et le bloc natif block_myoverview.
4. Étudier la duplication visuelle entre la navigation Boost desktop et la navigation globale Project N sans masquer les entrées natives.
5. Traiter les états vides, les cours masqués/terminés et les comptes multi-rôles sans modifier les règles métier.
6. Compléter les contrôles clavier, zoom 200 %, mode sombre natif et lecteurs d'écran avant proposition de fusion.

## Garde-fous

- Aucun remplacement des pages PHP natives ni du bloc `block_myoverview` dans cette première tranche.
- Aucune requête SQL directe pour reconstruire les cours.
- Aucune modification des capacités, inscriptions ou contrôles d'accès.
- Aucun changement des chaînes Moodle existantes pour une simple préférence stylistique.
- Ne pas fusionner dans `main` sans autorisation explicite.


## 29 décembre 2026 — revue des captures : suppression des listes de cours redondantes

La revue des captures Moodle 5.3 (administrateur et apprenant, mobile et desktop, clair et sombre) a mis en évidence une répétition sur le tableau de bord apprenant : les mêmes cours étaient présentés dans les cartes Project N puis dans le bloc natif « Course overview ». Les deux listes conduisaient aux mêmes pages et n'offraient pas deux usages distincts.

Décision de composition :
- les cours suivis restent présentés par le bloc natif Moodle block_myoverview, qui conserve ses filtres, tris et préférences utilisateur ;
- lorsqu'un bloc natif block_myoverview est présent dans la configuration active, le thème ne rend pas de seconde liste apprenant ; si ce bloc est absent et que des inscriptions apprenant existent, les cartes Project N assurent le raccourci de cours ;
- les cartes spécifiques Project N sont réservées aux cours enseignés, car elles regroupent des raccourcis de gestion natifs (participants, notes, paramètres) conditionnés par les capacités ;
- le titre du cours reste l'unique lien d'accès au cours dans ces cartes ; le lien d'action redondant « Accéder au cours » est supprimé ;
- les fonctions, filtres et blocs natifs ne sont ni masqués ni remplacés.

Le test Playwright vérifie maintenant l'absence de liste apprenant dupliquée et l'absence de lien répété vers la même destination dans les cartes formateur. Cette évolution corrige aussi une incohérence entre la description de la PR (titre comme lien principal) et le template qui ajoutait encore un second lien vers le cours.


## 29 décembre 2026 — annonce accessible de l'état vide des filtres natifs

Le module ARIA surveille désormais les régions `.block_myoverview [data-region="courses-view"]`, y compris lorsqu'elles sont montées après l'initialisation du thème. Lorsqu'un filtrage fait apparaître l'état vide natif sans carte de cours, son texte est annoncé dans une région `role="status"` / `aria-live="polite"` dédiée à ce changement.

Cette région est distincte du conteneur global de notifications Boost (`.toast-wrapper`) : elle ne remplace pas et ne duplique pas les annonces de notifications. Le thème ne crée aucun message visible, ne modifie pas les filtres et ne reconstruit pas l'état vide Moodle. La région live est placée dans le landmark principal pour éviter du contenu caché hors landmark.

Le test Playwright utilise un fixture hors écran isolé qui reproduit la transition DOM produite par le bloc natif lorsqu'un filtre ne retourne aucun cours ; il vérifie l'annonce sans modifier le bloc réel. Il vérifie le contrat d'annonce, pas le fonctionnement interne des filtres Moodle ; ceux-ci restent pilotés par le bloc natif et doivent aussi être contrôlés manuellement sur les plateformes cibles.


## Revue de la PR — corrections de robustesse

- Le chemin de la page Mes cours est reconnu par suffixe `/my/courses.php`, afin de fonctionner aussi lorsque Moodle est installé dans un sous-répertoire.
- La normalisation du texte annoncé dans `statusMessages()` utilise bien l'expression régulière JavaScript `/\\s+/g` (espaces et retours à la ligne).
- La réparation des noms des trois filtres de `block_myoverview` n'est plus appelée une seconde fois lors de l'événement `load` : l'initialisation et l'observateur DOM assurent déjà cette responsabilité.
- Le script d'audit axe-core n'exclut pas la règle `label-content-name-mismatch` : elle n'apparaît ni dans une liste d'exclusion ni dans une configuration de règles désactivées. Les contrôles de nommage des filtres restent donc audités.
- La présence des cours apprenant sur une installation neuve doit être validée sur un compte avec inscription et sans bloc `block_myoverview` sur le tableau de bord. La suppression des données et du template apprenant reste conditionnée à ce test : ils ne seront pas supprimés avant d'avoir établi qu'aucun scénario natif ne dépend d'une vue de repli.


## 29 décembre 2026 — composition conditionnelle du tableau de bord et navigation desktop

- Le renderer charge les blocs du tableau de bord avec les règles de visibilité natives de block_manager et vérifie la présence de block_myoverview. Si le bloc est présent, la liste apprenant reste entièrement native et Project N évite la duplication. S'il est absent et que des inscriptions apprenant existent, le panneau apprenant Project N sert de solution de repli. Aucun état vide apprenant artificiel n'est affiché aux comptes administrateurs ou formateurs sans inscription apprenant.
- Les cartes apprenant et formateur utilisent le titre du cours comme seul lien d'accès ; aucun second lien ne répète la même destination.
- À partir de 768 CSS px, la navigation primaire Boost reste visible. Elle peut contenir des liens d'administration et des entrées personnalisées propres au site, qui ne sont pas nécessairement représentés dans la navigation de tâches Project N. La navigation Project N expose ses quatre destinations principales sans masquer les entrées natives.
- Playwright vérifie la présence du panneau apprenant en fonction du bloc natif réellement rendu et ouvre/ferme le tiroir natif à 768 et 1280 CSS px.
- Le test de l'annonce de l'état vide utilise désormais un fixture hors écran isolé ; il ne remplace plus le DOM du bloc natif ni ne détruit ses gestionnaires d'événements.


Le chargement des blocs utilise la valeur par défaut de block_manager : les blocs masqués restent inclus lorsque la personne est en mode édition, afin de préserver les commandes natives de restauration et de gestion du tableau de bord.


Le panneau apprenant de repli n'est rendu que si des inscriptions apprenant existent. Un compte administrateur ou formateur sans inscription apprenant ne reçoit donc pas d'état vide « Mes cours suivis » artificiel ; les cours enseignés restent présentés dans le panneau de gestion dédié.


Le contrôle d'ouverture/fermeture du tiroir natif est testé via le bouton de navigation du header, commun aux versions Boost 4.5 et 5.x ; les contrôles de fermeture internes du tiroir varient selon les templates natifs.


### Ajustement après revue — 29 décembre 2026

La navigation primaire native Boost n'est pas masquée sur tablette ou desktop : « Administration du site » et les liens personnalisés par les clients doivent rester directement visibles. La navigation Project N complète les parcours usuels sans se substituer au menu natif. Le tiroir Boost conserve son comportement standard, sans CSS qui transforme le menu principal en tiroir obligatoire.

Le panneau apprenant de repli est rendu uniquement lorsqu'il existe des inscriptions apprenant et que le bloc natif `block_myoverview` est absent. Sans cours apprenant, aucun panneau Project N ni état vide de repli n'est affiché ; l'état vide éventuel du bloc natif reste sous la responsabilité de Moodle.
