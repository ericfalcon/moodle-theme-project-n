# Project N — Feuille de route

Cette feuille de route organise le cadrage, la conception, le développement, la validation et la publication de `theme_projectn`. Elle intègre dès le départ trois exigences structurantes : **Boost comme thème parent, conception mobile-first et accessibilité à chaque étape**.

Une phase n'est considérée comme terminée que lorsque ses livrables et critères d'acceptation sont vérifiés et documentés. Les statuts ne doivent pas être avancés sans preuve.

## État d'avancement

| Phase | Objet | Périmètre cible | État |
|---|---|---|---|
| P0 | Cadrage, spécifications et décisions | MVP | En cours |
| P1 | Socle Boost, design system et premiers composants d'interface | MVP | Socle et CI validés sur les quatre environnements de référence au 12/11/2026 ; clôture fonctionnelle globale à confirmer par revue des critères P1 |
| P2 | Espace apprenant | MVP | P2.1 et première tranche P2.2 fusionnées ; P2.3 conserve les interfaces natives Moodle sans synthèse de notifications propre au thème ; formats additionnels et validations manuelles restent à compléter |
| P3 | Espace formateur | MVP progressif | Première tranche fusionnée dans `main` (PR #7) : raccourcis natifs vers participants, notes et paramètres, affichés selon les API/capacités Moodle/Iomad ; CI verte sur les quatre environnements de référence |
| P4 | Espace administrateur | Version 1.x, après cadrage de la valeur ajoutée | À réaliser |
| P5 | Adaptation Iomad | Fondations et cloisonnement dans le MVP | À réaliser |
| P6 | Stabilisation et validation | MVP / version 1.0 | À réaliser |
| P7 | Documentation et publication | Version 1.0 | À réaliser |
| CI | GitHub Actions : contrôles PHP, PHPUnit Moodle, validation plugin, compilation SCSS et axe-core sur navigateur ; compléter progressivement | En cours |

P1 dispose désormais d'une validation CI réussie sur les quatre environnements de référence (11 tests, 50 assertions par environnement, zéro violation axe-core sur les états audités). La validation reste limitée aux états réellement couverts par le workflow. P2 est engagée ; la tête de PR #4 (`da6f62ae`) passe les contrôles qualité PHP 8.1/8.2/8.3 et la matrice navigateur sur Moodle 4.5/5.3 et Iomad 4.5/5.2. Les scénarios apprenant vérifient topics, weeks, singleactivity, disponibilités conditionnelles, accès réel, responsive et navigation native ; axe-core ne relève aucune violation imputable à Project N sur les états audités. Les formats additionnels des forks clients, les validations manuelles et P2.3 (échéances et notifications via les interfaces natives) restent à réaliser.

**Avancement au 10 novembre 2026 :** le squelette du plugin et une première couche de tokens/primitives SCSS sont enregistrés sur `feature/p1-foundation`. Voir [docs/P1-SOCLE-TECHNIQUE.md](docs/P1-SOCLE-TECHNIQUE.md) et [docs/P1-DESIGN-SYSTEM.md](docs/P1-DESIGN-SYSTEM.md). La compilation SCSS, l'installation Moodle et les tests multi-versions restent à effectuer. La palette de marque et la navigation ne sont pas figées. La première navigation globale est maintenant codée sur `feature/p1-foundation` : hook de sortie, callback, fournisseur de données, template Mustache, chaînes EN/FR et styles responsive. Voir [docs/P1-NAVIGATION-GLOBALE.md](docs/P1-NAVIGATION-GLOBALE.md). Elle propose provisoirement Accueil et Formations aux utilisateurs connectés non invités. Le tableau de bord personnel distingue maintenant les formations apprenant et enseignant dans deux sections, à partir des rôles et capacités effectifs au niveau des cours. Il affiche également les cinq prochaines actions issues du calendrier Moodle sur une fenêtre de 30 jours, sous réserve des événements d'action fournis par les modules. Son insertion passe par une surcharge ciblée du renderer Boost `main_content()`, sans copie du layout. Voir [docs/P1-ESPACE-APPRENANT.md](docs/P1-ESPACE-APPRENANT.md). Le code et les tests PHPUnit sont présents mais non exécutés ; l'installation, le rendu effectif et les tests multi-versions restent à faire. Le premier workflow GitHub Actions contrôle la syntaxe PHP sur plusieurs versions ; le workflow de tests installe désormais Moodle et Iomad depuis les forks GitHub, exécute PHPUnit et axe-core à chaque push sur Moodle 4.5/5.3 et Iomad 4.5/5.2 ; la matrice complète des autres versions reste planifiée/manuelle, est décrite dans [docs/P1-CI-TESTS.md](docs/P1-CI-TESTS.md).

## Jalons

| Jalon | Contenu | Critère de passage |
|---|---|---|
| J0 | Cadrage (P0) | Décisions structurantes, parcours, maquettes et matrice de tests documentés |
| J1 | Socle installable (P1) | Thème Boost installable et responsive, contrôles initiaux réussis |
| J2 | MVP fonctionnel (P2, P3 essentiel, fondations P5) | Parcours apprenant et formateur utilisables sur mobile et desktop ; tests Iomad et isolation validés |
| J3 | Version 1.0 publiable (P6, P7) | Matrice testée, accessibilité évaluée, documentation et paquet publiable prêts |
| J4 | Version 1.x | Espace administrateur enrichi et fonctions formateur avancées selon retours utilisateurs |

Les durées seront estimées à la fin de P0, une fois le périmètre MVP et les environnements disponibles confirmés.

## Décisions structurantes

| Sujet | Décision / orientation | Statut |
|---|---|---|
| Thème parent | Boost ; décision de principe retenue, détails d'héritage à documenter en P0 | Retenu |
| Référence ergonomique | Chamilo 1.x, explicitement pour les espaces apprenant, formateur et administrateur ; simplicité de navigation et de repérage, sans copie de l'identité visuelle ni du modèle métier | Retenu |
| Icônes | Icônes Font Awesome (`fa-...`) lorsque leur sens est clair, avec libellés visibles et noms accessibles ; compatibilité avec la version fournie par Moodle/Iomad | Retenu |
| Approche ergonomique | Mobile-first pour les trois espaces, puis adaptation tablette/desktop | Retenu |
| Navigation | Approche hybride : navigation globale Project N et navigation contextuelle native Moodle | Retenu ; détails à prototyper dans [docs/P0-NAVIGATION.md](docs/P0-NAVIGATION.md) |
| Analyse pédagogique | Analyse structurelle native et autonome du cours ; `local_abcld` facultatif pour enrichir avec les intentions déclarées et la comparaison prévu/réalisé | Retenu ; spécification dans [docs/P3-ANALYSE-PEDAGOGIQUE.md](docs/P3-ANALYSE-PEDAGOGIQUE.md) |
| Accessibilité | WCAG 2.2 AA, RGAA et EN 301 549 applicables ; validation continue | Retenu |
| CI | CI en place sur `feature/p1-foundation` : workflows GitHub Actions (syntaxe PHP, PHPUnit, axe-core) sur les forks Moodle et Iomad ; périmètre à compléter. Décision initiale conservée : « CI envisageable et à définir en P0 ; elle n'est pas exclue ». | Retenu sur la branche, à valider à la fusion |
| Licence | GPL v3 ou ultérieure envisagée, à confirmer | À confirmer |
| Compatibilité | Moodle 4.5–5.3 ; Iomad 4.5–5.2 ; compatibilité réelle à établir par génération et tests exécutés | À vérifier |
| Points d'extension | Inventaire des API, composants, renderers, layouts et templates nécessaires | À documenter |
| Tests utilisateurs | Tâches types et profils apprenant, formateur, administrateur ; inclure autant que possible des personnes en situation de handicap | À définir |

---

## P0 — Cadrage, spécifications et décisions

Le dossier de travail est suivi dans [docs/P0-CADRAGE.md](docs/P0-CADRAGE.md). Il rassemble la première analyse Boost, les parcours prioritaires, les exigences mobile-first, la stratégie de validation et les décisions restant à instruire. La décision d'architecture de navigation est détaillée dans [docs/P0-NAVIGATION.md](docs/P0-NAVIGATION.md). Ces documents ne valent pas validation de compatibilité : les prototypes et tests sur environnements réels restent à réaliser. Le retour d'expérience du thème Épure est documenté dans [docs/P0-REX-EPURE-PROJECTN.md](docs/P0-REX-EPURE-PROJECTN.md) : l'inventaire a été complété sur les renderers de cours, tableaux de bord et la configuration, mais reste une analyse statique. La cartographie technique [docs/P0-CARTOGRAPHIE-NAVIGATION.md](docs/P0-CARTOGRAPHIE-NAVIGATION.md) a été enrichie jusqu'à la section 69. La synthèse fonctionnelle du point 66.22 (comptes utilisateurs et cohortes) est consignée dans [docs/P0-SYNTHESE-66.22-COMPTES-COHORTES.md](docs/P0-SYNTHESE-66.22-COMPTES-COHORTES.md) ; elle clôt la synthèse de la section 66 sans valoir validation runtime, accessibilité ou mobile. Les sections 65 à 68 couvrent l'espace formateur, les comptes/cohortes, les catégories/cours et les méthodes d'inscription ; leurs comparaisons ciblées Moodle/Iomad 4.5 à 5.2 sont désormais consignées, avec les rôles Iomad et les personnalisations du fork Iomad 5.0. La synthèse ergonomique du point 67.13 (gestion des catégories et cours, navigation mobile-first, capacités et actions) est consignée dans la cartographie ; elle ne vaut pas validation runtime, accessibilité ou responsive. La section 69 fixe la méthode de comparaison interversions. La section 70 documente le modèle Moodle des rôles, capacités, contextes, attributions et dérogations, ainsi que les comparaisons ciblées Moodle/Iomad ; la matrice exhaustive et les tests runtime restent à réaliser. Le registre vivant des versions et écarts est maintenu dans [docs/P0-MATRICE-COMPATIBILITE.md](docs/P0-MATRICE-COMPATIBILITE.md). Les corrections documentaires de cohérence (métrique des capacités, numérotation, statut des constats non revalidés et version courante d'Épure) sont consignées dans la matrice, la cartographie et le REX Épure. Les sections consacrées aux activités, aux contrats techniques et aux fichiers/éditeurs sont également documentées. Cette cartographie reste une analyse statique ; elle ne clôture pas P0 et ne déclenche pas le développement.

**Objectif :** transformer la vision en spécifications vérifiables et sécuriser les décisions structurantes.

### Priorité de la cartographie restante
- **Point 70 — rôles et permissions :** modèle Moodle, déclarations de capacités, rôles Iomad, workflow de gestion et restrictions entreprise documentés en analyse statique. Les corrections de la matrice distinguent désormais les comptages de clés de capacités et d'occurrences de lignes, et signalent comme non revalidés les constats sur l'état exact des forks, les personnalisations 5.0, le chemin sans entreprise courante, l'articulation Iomad de `CAP_PROHIBIT` et la tâche de réinitialisation des rôles. Les tests runtime restent à réaliser.
- **Point 71 — rapports d'administration et Report Builder :** architecture des rapports système et personnalisés, parcours d'édition, audiences, permissions, planifications et exports documentés ; comparaison Moodle 4.5–5.3 établie par SHA. Les sources Iomad et les rapports autonomes sont cartographiés. L'isolation des données par entreprise dans les sources Report Builder Iomad est un point de vérification runtime prioritaire, non une vulnérabilité démontrée.

La cartographie technique doit désormais privilégier **Moodle standard**. Les travaux déjà réalisés sur Iomad constituent une base suffisante pour suspendre l'approfondissement de son administration, sauf lorsqu'un écart Iomad conditionne directement un parcours Moodle ou une décision d'architecture.

Ordre de priorité pour la suite de P0 :
1. consolider la cartographie des parcours apprenant et formateur Moodle, en vérifiant les éventuels angles morts et les différences entre versions ; l'espace formateur a fait l'objet d'une première synthèse en section 65 ;
2. poursuivre l'analyse de l'administration Moodle standard : comptes utilisateurs/cohortes (section 66), catégories/cours (section 67), méthodes d'inscription (sections 68.1–68.18), rôles/capacités/contextes (section 70) et rapports d'administration/Report Builder (section 71) sont documentés. Reste notamment l'analyse des paramètres de plateforme et des autres domaines transversaux. Chaque tranche doit être comparée aux cinq générations Moodle 4.5 à 5.3 et consignée dans le registre de compatibilité ;
3. approfondir les mécanismes transversaux qui conditionnent les parcours : banque de questions, formulaires, notifications, navigation contextuelle et contrats techniques (capabilities, Output API, renderers, templates, AMD/JavaScript, événements et attributs DOM) ;
4. approfondir les écarts Iomad qui conditionnent directement les parcours Moodle : le contrôle d'accès aux cours, les rôles/contextes d'entreprise et les personnalisations du fork 5.0 sont identifiés ; les plugins et synchronisations Iomad restent à examiner par domaine, toujours à génération Moodle équivalente ;
5. maintenir distincts les constats issus de l'analyse statique et les validations qui nécessitent une installation, des scénarios runtime ou des tests d'accessibilité.

Cette priorité ne réduit pas le périmètre Iomad du projet : elle remet simplement Moodle natif au centre de l'analyse, conformément à l'objectif d'un thème Moodle compatible Iomad.

Livrables :
- cartographie des parcours pertinents de Chamilo et Moodle : principes ergonomiques retenus, éléments écartés ;
- parcours détaillés des trois espaces, avec priorités et tâches réalisables sur smartphone ;
- architecture de l'information et stratégie de navigation mobile, tablette et desktop ;
- inventaire des composants Boost/Moodle réutilisables et des points d'extension sur la matrice cible ;
- analyse de l'héritage Boost : layouts, templates, composants, contraintes et risques de surcharge ;
- architecture du thème et limites éventuelles d'un plugin compagnon facultatif ;
- matrice de compatibilité Moodle/Iomad et disponibilité réelle des environnements de test ;
- stratégie CI : lint, tests PHPUnit/Behat pertinents, contrôles de qualité et axe-core selon faisabilité ;
- protocole de tests utilisateurs avec tâches types et indicateurs : réussite, erreurs, demandes d'aide, temps et difficultés ;
- critères d'acceptation fonctionnels, techniques, sécurité, responsive et accessibilité ;
- maquettes mobile-first des trois espaces, puis déclinaisons tablette et desktop ;
- design system initial et règles de contenu ;
- estimation des jalons et définition précise du MVP.

Critères d'acceptation :
- les trois espaces sont décrits et leurs priorités mobiles explicites ;
- chaque parcours MVP dispose d'une maquette smartphone et d'une déclinaison grand écran ;
- le choix Boost et les surcharges envisagées sont justifiés techniquement ;
- les parcours restent fondés sur les mécanismes natifs Moodle ;
- le contexte Iomad et les risques de cloisonnement sont pris en compte dès la conception ;
- les exigences d'accessibilité sont intégrées aux spécifications et maquettes ;
- les versions cibles et environnements réellement testables sont distingués des simples objectifs.

## P1 — Socle Boost et design system responsive

**Objectif :** créer une base installable, maintenable et cohérente, conçue mobile-first.

Livrables :
- squelette installable `theme_projectn`, héritant de Boost ;
- `version.php`, langues et chaînes (anglais puis français) ;
- design tokens : couleurs, typographie, espacements, rayons, ombres et états ;
- composants Project N réutilisables ;
- layouts et navigation responsive ;
- comportements tactiles et clavier ;
- réglages de personnalisation limités aux besoins identifiés ;
- stratégie de surcharge sélective des templates Boost ;
- première configuration de CI si retenue en P0.

Critères d'acceptation :
- installation, activation, désactivation et mise à niveau vérifiées sur les premières versions de référence ;
- navigation utilisable sur smartphone, tablette et desktop ;
- aucune dépendance à un survol pour accéder à une fonction ;
- cibles tactiles conformes aux objectifs de conception ;
- pas de défilement horizontal global à 320 CSS px ;
- focus visible, sémantique et contrastes contrôlés ;
- contrôles automatisés et manuels documentés.

## P2 — Espace apprenant

**Objectif :** rendre les formations et les accès natifs immédiatement repérables, sans dupliquer les outils Moodle.

Périmètre :
- tableau de bord centré sur les formations et actions à réaliser ;
- cartes et listes de cours adaptées aux petits écrans ;
- progression et prochaines activités ;
- échéances et notifications ;
- page de cours et navigation entre sections ;
- accès aux ressources et activités ;
- états vides, erreurs et messages d'aide ;
- présentation des contenus et activités sur smartphone.

Critères d'acceptation :
- informations conformes aux droits et inscriptions Moodle ;
- liens vers les prochaines actions exacts ;
- parcours testés sur smartphone réel, tablette et desktop ;
- tâches types testées auprès d'apprenants ; résultats documentés sans prétendre à une représentativité statistique avec un petit échantillon ;
- utilisabilité au clavier et avec lecteur d'écran ;
- états dynamiques perceptibles autrement que par la couleur seule ;
- aucune régression d'accessibilité connue non traitée.

## P3 — Espace formateur

L'analyse pédagogique du cours est conçue comme une fonctionnalité native et autonome de Project N, utilisable sans plugin compagnon. `local_abcld` reste facultatif et peut enrichir le rapport avec les storyboards et intentions explicitement déclarées, ainsi que la comparaison entre scénario prévu et structure Moodle observée. Le thème ne duplique pas le moteur de scénarisation. La spécification et les critères de validation sont détaillés dans [docs/P3-ANALYSE-PEDAGOGIQUE.md](docs/P3-ANALYSE-PEDAGOGIQUE.md).


**Objectif :** rendre les outils natifs de création et de pilotage d'un cours plus lisibles, sans créer de parcours métier parallèle.

Périmètre MVP :
- présentation et hiérarchisation visuelle des commandes natives de création et de gestion ;
- adaptation responsive des pages natives de cours et d'activités ;
- accès direct aux paramètres, participants, évaluations et prévisualisation natifs, selon les capacités Moodle/Iomad.

Version 1.x :
- réorganisation avancée et réutilisation enrichie des contenus ;
- accès consolidé aux participants, évaluations et corrections ;
- amélioration des opérations complexes sur smartphone.

Les opérations pédagogiques restent réalisées par les outils Moodle/Iomad. Project N ne crée pas de workflow de création ou de gestion concurrent.

Critères d'acceptation :
- aucune fonction guidée ne crée un format de cours propriétaire ;
- les réglages natifs restent accessibles ;
- capacités et contextes Moodle respectés ;
- parcours testés avec plusieurs profils de formateurs ;
- ajout d'activités et organisation testés sur smartphone et desktop ;
- dialogues, sélecteurs, formulaires et interactions accessibles ;
- aucune opération n'est déclarée mobile-compatible sans test réel.

## P4 — Espace administrateur

**Objectif :** rendre l'administration native plus repérable sans réécrire le cœur de Moodle.

Périmètre version 1.x :
- centre de gestion organisé par domaines ;
- raccourcis vers les actions fréquentes ;
- recherche et regroupements thématiques des réglages ;
- accès aux fonctions de gestion des utilisateurs, cours, plugins, rapports et maintenance ;
- renvoi vers les pages natives pour les formulaires, validations et contrôles de droits ;
- consultation mobile et accès aux opérations courantes.

Le lancement de cette phase dépendra d'une démonstration de valeur ajoutée par rapport à la recherche et à la navigation d'administration natives.

Critères d'acceptation :
- raccourcis conditionnés par les capacités effectives ;
- aucune donnée ni action exposée à un rôle non autorisé ;
- pages natives toujours accessibles ;
- parcours testés avec plusieurs profils de droits ;
- interface adaptée au smartphone, sans rendre les opérations complexes impraticables.

## P5 — Adaptation Iomad

**Objectif :** présenter correctement les contextes et interfaces multi-entreprises Iomad, sans modifier leurs mécanismes.

Travaux anticipés :
- environnements Iomad de test identifiés dès P0 ;
- détection et points d'intégration conçus dès P1 ;
- fonctionnement Moodle standard garanti en l'absence d'Iomad.

Périmètre MVP :
- détection fiable de l'environnement Iomad ;
- présentation du contexte entreprise et des interfaces Iomad natives ;
- adaptation visuelle des menus selon les capacités et contextes effectifs ;
- accès aux fonctions natives de gestion d'entreprise, sans réimplémentation ;
- tests dédiés du cloisonnement des données entre entreprises.

Version 1.x :
- enrichissement de l'espace gestionnaire d'entreprise et de ses raccourcis ;
- couverture élargie des fonctions spécifiques Iomad.

Critères d'acceptation :
- tests sur Iomad 4.5 LTS, 5.0, 5.1 et 5.2 dès qu'un environnement correspondant est disponible ; distinguer la branche expérimentale Iomad 4.5 de la branche LTS ;
- absence de fuite de données entre entreprises, vérifiée par des tests dédiés ;
- rôles, capacités et contextes contrôlés ;
- aucune dépendance Iomad dans le chemin d'exécution Moodle standard ;
- parcours Iomad du MVP validés sur smartphone et desktop ;
- écarts de compatibilité documentés.

## P6 — Stabilisation et validation

**Objectif :** consolider la qualité avant publication.

Périmètre :
- tests d'installation, mise à niveau et désinstallation sur la matrice retenue ;
- tests de régression Moodle et Iomad ;
- tests avec les activités natives et les plugins courants du périmètre ;
- revue de sécurité et des contrôles d'accès ;
- tests responsive sur appareils réels et navigateurs ciblés ;
- mesure des performances, notamment sur réseau mobile ;
- CI et tests automatisés si retenus en P0 ;
- axe-core et tests manuels d'accessibilité ;
- tests clavier, lecteurs d'écran, zoom, contraste, reflow et interactions tactiles ;
- tests utilisateurs de validation et correction des anomalies.

Critères d'acceptation :
- aucun défaut bloquant connu non traité ;
- compatibilités annoncées appuyées par des tests réels ;
- parcours principaux validés sur smartphone, tablette et desktop ;
- résultats axe-core analysés et anomalies pertinentes corrigées ;
- tests manuels documentés ;
- limites connues et écarts résiduels publiés.

## P7 — Documentation et publication

**Objectif :** rendre le thème installable, compréhensible et maintenable.

Livrables :
- vérification de l'unicité du nom de composant ;
- licence GPL compatible confirmée et en-têtes ajoutés ;
- `version.php` renseigné selon les versions effectivement supportées ;
- documentation d'installation, mise à jour et désinstallation ;
- guide administrateur ;
- guide formateur ;
- guide apprenant si nécessaire ;
- documentation Iomad et réglages ;
- déclaration d'accessibilité et limites connues ;
- documentation des tests et de la CI ;
- changelog et procédure de contribution ;
- paquet et première version stable publiables dans le répertoire des plugins Moodle.

Critères d'acceptation :
- documentation conforme à la version publiée ;
- installation vérifiée sur environnement vierge ;
- versions supportées et non supportées clairement indiquées ;
- procédure de signalement des anomalies disponible.

---

## Architecture et garde-fous

- Livrable principal : thème Moodle autonome `theme_projectn`, enfant de Boost.
- Un éventuel `local_projectn` ne sera créé que si une logique métier le justifie ; il ne sera jamais une dépendance obligatoire.
- Aucun format de cours propriétaire.
- API, composants, capacités, contextes et formulaires natifs privilégiés.
- Surcharges de templates sélectives, justifiées et documentées.
- Adaptations Iomad isolées et conditionnelles.
- Aucune logique d'autorisation parallèle aux capacités Moodle.
- Aucun code ou asset Chamilo/Épure copié sans vérification de licence et décision explicite.
- Le thème web mobile ne remplace pas l'application mobile Moodle.

## Qualité : validation à chaque étape

Chaque fonctionnalité est examinée selon cinq axes indissociables :

1. **Fonctionnel** — le parcours répond au besoin et respecte les comportements Moodle attendus.
2. **Technique** — le code suit les API et conventions Moodle, reste maintenable et compatible avec la matrice.
3. **Sécurité** — capacités, contextes, validations et données sont correctement protégés.
4. **Responsive et performance** — fonctionnement et confort d'usage sur smartphone, tablette et desktop, avec attention aux réseaux mobiles.
5. **Accessibilité** — WCAG 2.2 AA, RGAA et EN 301 549 applicables, vérifiés dès la conception.

La validation accessibilité combine axe-core, tests clavier, focus, contrastes, zoom à 200 %, reflow à 320 CSS px, lecteurs d'écran (NVDA et TalkBack), noms accessibles, annonces d'état et interactions tactiles. Un résultat axe-core sans anomalie ne suffit pas à déclarer un parcours accessible.

## Mesure par l'usage

Les tâches types sont rejouées aux jalons majeurs et comparées, lorsque cela est pertinent, à Moodle standard. Mesures : taux de réussite, temps de réalisation, erreurs, demandes d'aide et difficultés observées. Les tests couvrent apprenants, formateurs et administrateurs ; des utilisateurs en situation de handicap sont associés autant que possible. Les petits échantillons servent à détecter des problèmes d'usage, pas à revendiquer une validation statistique.

## Hors périmètre

- réécriture du moteur Moodle ;
- remplacement généralisé des formulaires et mécanismes natifs ;
- création d'un format de cours propriétaire ;
- dépendance obligatoire à un plugin compagnon ;
- modification de l'application mobile Moodle ;
- reproduction de l'interface ou reprise de code/assets Chamilo.

## Règle de mise à jour

La feuille de route est mise à jour à chaque évolution significative. Chaque tranche de cartographie validée doit être intégrée au dépôt avant de poursuivre l'analyse ; le numéro de section et son périmètre sont reportés ici lorsque cela modifie l'état ou l'ordre des travaux. Une phase ne passe à « Terminée » qu'après vérification de tous ses livrables et critères d'acceptation. Les éléments partiellement réalisés sont signalés comme tels, avec les preuves ou tests associés. Toute décision structurante est datée et justifiée.


## Mise à jour P2 — 12 novembre 2026

La branche `feature/p2-learner-workspace` est créée depuis le commit `7eab6f880364dc5f689ecaca09cc6b4a7831fb17` de `main`. Le document `docs/P2-ESPACE-APPRENANT.md` fixe les incréments P2.1 à P2.5, les règles de sécurité Moodle, les parcours apprenant, les exigences mobile-first et la matrice minimale de validation. Aucun état fonctionnel nouveau n'est déclaré terminé par cette seule documentation. La prochaine réalisation est P2.2 : analyser les points d'extension de la page de cours Boost/Moodle sur la matrice 4.5–5.3, puis implémenter une adaptation ciblée sans remplacer le moteur natif de format de cours.


## Mise à jour navigation mobile — 13 novembre 2026

La branche `feature/p2-learner-workspace` reçoit une première barre de navigation basse à quatre destinations natives (accueil, formations, calendrier, profil), fixe sous 768 CSS px et dans le flux sur les écrans plus larges. Elle prévoit les zones de sécurité mobiles et se masque au focus d'un champ de saisie. Un contrôle Playwright du clic sur le menu utilisateur natif est ajouté sur les pages apprenant/administrateur et aux quatre largeurs de référence. Ces évolutions restent en attente de validation CI sur les quatre environnements ; elles ne clôturent ni P2.2 ni P2.5.


## Mise à jour P2 — 15 novembre 2026

Ajout de `tests/ci/learner-course-check.cjs` et de son étape dédiée dans le workflow réutilisable. Le contrôle utilise un véritable compte apprenant inscrit à deux cours (formats `topics` et `weeks`), vérifie l'accès natif, l'activité visible, l'absence d'activité masquée et le reflow horizontal à 320/390/768/1280 CSS px. Voir `docs/P2-ESPACE-APPRENANT.md`, section 12. Cette évolution est codée mais non validée tant que la CI du dernier SHA n'a pas terminé avec succès.


## Mise à jour P2.2 — 15 novembre 2026 (en cours)

Les fixtures de CI couvrent maintenant, en plus de `topics` et `weeks` : le format natif `singleactivity` avec redirection vers une activité Page principale, et deux sections à disponibilité conditionnelle (condition de date satisfaite / non satisfaite). Le script Playwright vérifie l'accès apprenant et le reflow aux quatre largeurs de référence.

**Statut :** tests codés, non exécutés/validés sur les environnements de référence après ces derniers commits. La PR #4 reste en brouillon ; la CI précédemment observée sur la tête antérieure était en échec avec journaux indisponibles. P2.2 n'est pas terminée.


## Suivi CI P2.2 — 15 novembre 2026

Les scénarios `singleactivity` et disponibilité de section sont ajoutés au code et à la documentation, mais leur validation est bloquée par les runs `43748266551` (qualité) et `43748266547` (plateformes), tous deux en échec. Les logs sont indisponibles (`BlobNotFound`) et aucun artefact de diagnostic n'est retourné. P2.2 reste **en cours**, sans fusion.


## Validation CI P2.2 — 26 décembre 2026

La tête `da6f62ae381edc501fc1ecc9b28467da6f3f9817` de `feature/p2-learner-workspace` est validée : qualité PHP 8.1/8.2/8.3 et matrice `Platform integration and accessibility` réussies sur Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2 (run `52005812828`). Les tests Playwright couvrent les cours `topics`, `weeks` et `singleactivity`, les sections à disponibilité conditionnelle et les largeurs 320/390/768/1280 CSS px. Les audits axe-core concluent à zéro violation imputable à Project N dans les états audités ; les violations natives Moodle/Iomad restent rapportées séparément. La PR #4 reste en brouillon : la validation automatisée de cette tranche est acquise, mais elle ne clôt pas toute P2.2 (formats additionnels utilisés chez les clients, vérifications manuelles clavier/lecteurs d'écran et reflow) ni P2.3 (notifications natives).


## Reprise P3 — 27 décembre 2026

La PR #6 a été fusionnée dans `main` (commit `2ed9674ffee3e4e035ae46562a2b280d980ab360`) : le tableau de bord distingue désormais les cours suivis et les cours enseignés, avec deux templates Mustache. La première tranche P3 est engagée sur `feature/p3-teacher-course-actions` : les cartes de cours enseignés exposent des raccourcis natifs vers les participants, le rapport de notes et les paramètres, chacun conditionné par les capacités effectives dans le contexte du cours. Les libellés français du tableau de bord ont été ramenés au vocabulaire générique Moodle ; les chaînes du thème restent personnalisables avec `tool_customlang`, sans reproduire le moteur spécialisé d'Épure. Voir [docs/P3-ESPACE-FORMATEUR.md](docs/P3-ESPACE-FORMATEUR.md). Cette tranche n'est pas considérée comme validée avant réussite de la CI complète et vérification des parcours navigateur.

## Mise à jour P3 — 29 décembre 2026 : premières pages visibles

Le chantier de première impression est engagé sur `feature/p3-first-impression-pages`, depuis `main`. Il couvre l'accueil du site, le tableau de bord personnel et Mes cours. Une première couche SCSS ciblée a été ajoutée pour les pages natives, et la hiérarchie des cartes du tableau de bord est renforcée. Le document de suivi est [P3-PREMIERE-IMPRESSION.md](docs/P3-PREMIERE-IMPRESSION.md).

Cette première tranche n'est pas une refonte achevée : les sélecteurs doivent être vérifiés sur les environnements Moodle/Iomad, puis le rendu doit être inspecté à plusieurs largeurs, en mode sombre et avec les contrôles d'accessibilité. La page Mes cours utilise le type de page natif `my-index` et la classe de corps `page-mycourses` dans Moodle 5.3 ; les styles utilisent cette classe dédiée pour ne pas confondre Mes cours et le tableau de bord.


## P3 — Deuxième tranche première impression — 29 décembre 2026

La branche `feature/p3-first-impression-pages` complète le premier lot visuel des trois pages prioritaires. La navigation globale sépare désormais Accueil, Tableau de bord et Mes cours ; le profil reste dans le menu utilisateur Moodle. Des panneaux d'orientation sont ajoutés à l'accueil et à Mes cours sans remplacer leurs contenus ou contrôles natifs. Les cartes du tableau de bord évitent les liens redondants vers un même cours. Les tests PHPUnit et Playwright vérifient les destinations, les états courants et la présence des présentations attendues.

**Statut :** contrôles qualité PHP et matrice plateforme à confirmer sur la dernière tête après les réparations ARIA ciblées et la configuration du scénario d'accueil. Le rendu réel et la compatibilité restent à valider sur Moodle 4.5/5.3 et Iomad 4.5/5.2. Ce lot ne clôt pas la refonte ergonomique ni la validation manuelle.


## Compléments P3 — cartes de cours et synchronisation des audits — 29 décembre 2026

Les cartes des espaces apprenant et formateur affichent désormais une action explicite « Accéder au cours », avec un nom accessible contextualisé par le titre du cours. Les raccourcis de gestion formateur restent distincts et conditionnés par les capacités Moodle/Iomad.

La dernière CI a réussi les contrôles de qualité PHP, ainsi que l'intégration Moodle 4.5 et Moodle 5.3. Les deux environnements Iomad ont échoué sur une assertion Playwright vérifiant les noms accessibles des barres de progression de Mes cours. Le journal situe l'échec juste après la connexion, avant l'audit axe-core : l'assertion vérifiait trop tôt le DOM, avant l'initialisation asynchrone du module AMD. Le test attend désormais explicitement la réparation ARIA, avec un délai maximal, sans assouplir le critère. Une nouvelle CI sera déclenchée après regroupement du lot suivant.


## P3 — Préparation de la revue visuelle — 29 décembre 2026

Les rapports axe-core des trois premières pages sont sans violation bloquante sur Moodle 4.5/5.3 et Iomad 4.5/5.2. Une anomalie mineure propre à l'autocomplétion d'administration Iomad reste identifiée comme dette de la plateforme. Le script CI produit désormais des captures de revue des pages Accueil, Tableau de bord et Mes cours, pour les vues administrateur et apprenant, en mobile (390 px) et desktop (1280 px), avec captures sombres supplémentaires sur Moodle 5.3. La revue visuelle humaine reste à effectuer ; la PR #17 n'est pas fusionnée.


## P3 — Revue visuelle initiale et état vide — 29 décembre 2026

La première revue des captures Moodle 5.3 confirme que l'accueil est lisible sur mobile et desktop. Elle met en évidence un état vide redondant sur le tableau de bord lorsque le compte ne possède aucun cours : le panneau Project N répétait le message du bloc natif `block_myoverview`. Le renderer laisse désormais le bloc natif porter seul cet état ; Playwright vérifie cette règle.

Le script de capture a également été corrigé : focus résiduel et infobulles neutralisés, captures mobiles prises sur le viewport réel pour représenter correctement la navigation fixe, captures desktop conservées en pleine page.

**À poursuivre :** vérifier la CI sur le dernier SHA et examiner les nouvelles captures ; clarifier la complémentarité entre cartes rapides Project N et bloc natif de cours ; analyser la double navigation desktop Boost/Project N sans supprimer les entrées natives. PR #17 reste en brouillon et non fusionnée.


## P3 — Revue de composition du tableau de bord — 29 décembre 2026

La revue des captures de la PR #17 a révélé une liste de cours apprenant dupliquée : les cartes Project N répétaient le contenu du bloc natif block_myoverview. La composition est ajustée : Moodle conserve la liste des cours suivis et ses filtres lorsqu'un bloc block_myoverview est présent dans la configuration active ; si l'utilisateur n'a pas ce bloc et possède des inscriptions apprenant, les cartes Project N assurent le raccourci de cours. Les cartes formateur ajoutent leurs actions de gestion autorisées. Le titre du cours est l'unique lien d'accès dans ces cartes. Validation CI requise sur la nouvelle tête de branche ; la revue visuelle reste en cours.


## P3 — Navigation principale desktop — 29 décembre 2026

Les captures desktop montraient les mêmes destinations dans la navigation primaire Boost et dans la barre Project N. À partir de 768 CSS px, Project N devient l'unique navigation primaire visible. Les liens Boost restent accessibles dans le tiroir natif ; le bouton d'ouverture de ce tiroir est exposé sur tablette et desktop. Les menus secondaires, actions de page et contrôles utilisateur natifs ne sont pas supprimés. Playwright vérifie l'ouverture et la fermeture du tiroir sur les plateformes cibles.


Le panneau de repli n'est rendu que si des inscriptions apprenant existent. Les comptes administrateurs ou formateurs sans inscription apprenant ne reçoivent pas de panneau vide « Mes cours suivis ».
