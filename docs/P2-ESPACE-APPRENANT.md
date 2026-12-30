# P2 — Espace apprenant

> Document de conception et de suivi de réalisation. Les éléments non testés ne sont pas réputés implémentés ni compatibles.

## 1. Objectif et périmètre

P2 transforme le tableau de bord existant en un espace apprenant cohérent et complète le parcours dans le cours. Le thème organise l'information et facilite les accès ; Moodle reste responsable des inscriptions, disponibilités, achèvements, échéances, notifications, capacités et contrôles d'accès.

Incréments livrables :
1. **P2.1 — Tableau de bord** : deux présentations Mustache (apprenant et formateur), listes de cours issues des inscriptions et rôles natifs, états vides et accès directs.
2. **P2.2 — Page de cours** : hiérarchie du cours, accès aux sections et activités, navigation native conservée, présentation mobile.
3. **P2.3 — Échéances et notifications** : conserver les interfaces natives Moodle (calendrier, cloche et pages de notifications) ; aucune synthèse ni compteur parallèle n'est ajouté au tableau de bord.
4. **P2.4 — États et aide** : chargement, absence de contenu, activité indisponible, erreur et aide contextuelle.
5. **P2.5 — Validation** : parcours complets, tests automatisés et manuels, accessibilité et responsive.

## 2. Principes fonctionnels

- Les cours affichés proviennent des API d'inscription Moodle ; aucun cours n'est déduit d'une simple URL ou d'un rôle global.
- Les cours où l'utilisateur intervient comme formateur restent distingués des formations suivies comme apprenant. Un compte peut apparaître dans les deux espaces.
- Les activités et ressources sont affichées selon leur disponibilité et leur visibilité effectives.
- Les indicateurs de progression, la prochaine activité et les échéances restent présentés par les interfaces natives Moodle ; le tableau de bord Project N ne les recalcule pas et ne les agrège pas.
- Les notifications restent accessibles par la cloche et les interfaces natives Moodle/Boost. Project N ne duplique ni leur compteur, ni leur liste, ni leurs préférences.
- Les liens vers les pages natives conservent leurs contrôles d'accès serveur. Masquer un lien n'est jamais une mesure de sécurité.

## 3. Parcours prioritaires

### A. Reprendre une formation
1. Depuis le tableau de bord, repérer une formation suivie.
2. Comprendre son avancement, si le suivi est activé.
3. Identifier l'action suivante lorsqu'une activité visible reste à réaliser.
4. Ouvrir l'activité dans Moodle.
5. Revenir au cours et retrouver sa structure.

### B. Retrouver une activité dans un cours
1. Ouvrir un cours depuis le tableau de bord ou la liste native.
2. Identifier les sections et leur disponibilité.
3. Parcourir les ressources et activités dans l'ordre pédagogique du cours.
4. Ouvrir une activité et utiliser la navigation contextuelle Moodle.
5. Conserver les repères lorsque l'index du cours est replié sur smartphone.

### C. Traiter une échéance
1. Repérer une échéance sur le tableau de bord.
2. Identifier le cours, la date et l'action attendue.
3. Ouvrir l'action uniquement si l'API Moodle la déclare actionnable et fournit une URL valide.
4. Sans URL, afficher l'information sans faux bouton.

## 4. Architecture technique

- Le tableau de bord reste un fournisseur de contexte minimal (classes/output/learner_dashboard.php) et deux templates Mustache distincts. Le fournisseur ne calcule aucun indicateur métier.
- La page de cours reste rendue par Moodle et son format de cours. P2 privilégie les API Output et les points d'extension documentés de Boost/Moodle ; aucune copie complète du layout ou du moteur de format de cours.
- Navigation primaire/secondaire, fil d'Ariane, index du cours, liens précédent/suivant et contrôles d'activité natifs sont conservés.
- Toute surcharge Mustache est limitée à un composant précis, justifiée par un besoin démontré et comparée entre Moodle 4.5 à 5.3. Les chemins public/ et changements de templates sont pris en compte.
- Iomad n'ajoute aucune dépendance au chemin Moodle standard. Aucune requête directe aux tables Iomad.
- Les fonctions d'affichage et de navigation ne contournent jamais les capacités et contextes Moodle.

## 5. Mobile-first et accessibilité

- Conception d'abord à 390 CSS px, vérification à 320, 768 et 1280 CSS px.
- Aucun défilement horizontal global ; traitement dédié des contenus intrinsèquement larges.
- Cibles tactiles visées : au moins 44 × 44 CSS px pour les commandes principales.
- Titres de liens explicites ; libellés d'action compréhensibles hors contexte.
- Les indicateurs natifs conservés dans les pages Moodle gardent leur sémantique et leur nom accessible.
- Les états ne reposent jamais sur la couleur seule.
- Ordre DOM, visuel et focus cohérents ; focus visible ; clavier complet.
- Menus et tiroirs utilisables au clavier et au tactile, sans survol obligatoire.
- Vérifications axe-core, clavier, zoom 200 %, reflow 320 CSS px, NVDA et TalkBack. Zéro violation axe-core sur les états testés est requis, mais ne suffit pas à conclure à l'accessibilité.

## 6. Matrice minimale de scénarios

| Scénario | Données / profil | Résultat attendu |
|---|---|---|
| Aucun cours | Apprenant sans inscription active | État vide explicite, aucun faux lien |
| Cours sans achèvement | Suivi désactivé | Pas de progression artificielle |
| Cours avec suivi d'achèvement | Activités suivies, certaines terminées | Le lien vers les outils natifs permet de consulter l'état détaillé |
| Activité masquée | Activité non visible | Les règles natives de visibilité restent appliquées dans le cours |
| Cours inaccessible | Inscription suspendue ou accès expiré | Contrôle serveur conservé, accès non garanti |
| Échéances | Calendrier Moodle | Accès à l'interface native, sans agrégation propre au thème |
| Multi-rôle | Apprenant dans un cours, formateur dans un autre | Deux espaces distincts |
| Iomad multi-entreprise | Utilisateur dans un contexte entreprise | Aucune donnée hors périmètre |

## 7. Validation requise

Chaque incrément fournit :
- tests PHPUnit non vides et assertions pertinentes ;
- contrôles de syntaxe et validation du plugin ;
- tests Moodle 4.5 et 5.3, Iomad 4.5 et 5.2 à chaque PR ; matrice complète planifiée pour les versions intermédiaires ;
- axe-core sur les pages et états réellement concernés, à toutes les largeurs prévues ;
- tests manuels clavier, tactile et lecteur d'écran ;
- inspection des logs et artefacts CI, correction des échecs avant fusion.

La validation du tableau de bord ne vaut pas validation de la page de cours ni des notifications. Les parcours non couverts restent explicitement « à valider ».

### 7.1 Diagnostic du menu natif et fiabilité de l'audit navigateur — 13 novembre 2026

Le run GitHub Actions `43422808668` a exécuté PHPUnit avec succès sur Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2. Les trois premiers audits navigateur ont ensuite échoué lors du clic sur `#user-menu-toggle` ; Iomad 5.2 a été annulé. Le DOM confirme que Moodle rend le template natif attendu (attribut `data-toggle` sur Bootstrap 4.6, `data-bs-toggle` sur Bootstrap 5), mais le menu ne reçoit pas l'état d'ouverture. La cause précise de l'absence d'initialisation Bootstrap reste à établir.

Le premier script d'audit ne sauvegardait son JSON qu'à la fin de tous les parcours : une exception de menu faisait perdre le rapport détaillé des audits précédents. Le commit `fb980051188b982eca7b286299f9fee65a565b10` corrige cette faiblesse et attend les modules AMD natifs `theme_boost/loader` et `core/usermenu` avant le clic. Le nouveau run `43424395033` doit confirmer si le problème provenait d'une course de chargement ou d'une initialisation réellement absente. **Ne pas déclarer le menu corrigé avant réussite du clic dans les quatre environnements.**

Les captures d'écran précédentes montrent aussi des violations `label-content-name-mismatch` détectées avant l'échec du menu. Elles doivent être examinées dans les rapports JSON partiels du nouveau run et attribuées précisément à un composant Project N ou Moodle/Iomad natif avant toute correction ou exclusion.


## 8. Suivi des incréments

| Incrément | État initial | Critère de clôture |
|---|---|---|
| P2.1 Tableau de bord | Première implémentation présente ; couverture partielle | Scénarios automatisés et testés sur les quatre environnements de référence |
| P2.2 Page de cours | Première couche CSS et contrôles navigateur topics/weeks présents ; audit axe-core des pages d’activités depuis un cours standard en cours | Parcours sections/activités utilisable et accessible sur smartphone et desktop, avec formats natifs et états conditionnels vérifiés |
| P2.3 Échéances / notifications | Interfaces natives conservées ; annonce ARIA des toasts Boost ajoutée ; CI verte après PR #10 | Vérification manuelle au lecteur d'écran et validation des usages réels |
| P2.4 États / aide | Première amélioration des états vides en cours : action suivante rapprochée du message | États vides, erreurs, indisponibilités et aides testés ; rendu vérifié sur les quatre plateformes |
| P2.5 Validation | Partielle | CI et tests manuels documentés, aucune anomalie bloquante non traitée |


## 9. Analyse technique P2.2 — page de cours

**État au 12 novembre 2026 : première couche CSS P2.2 ajoutée sur le DOM natif ; validation runtime encore en attente.** L'analyse statique des points d'entrée principaux est terminée. Le thème ne surcharge ni `course/view.php`, ni le renderer du format, ni les templates core. Les styles sont limités à `.path-course-view` et aux structures de sections/activités natives ; ils préservent l'ordre DOM et les contrôles Moodle. Les références ci-dessous sont les têtes de branches consultées le 12 novembre 2026.

### 9.1 Contrat de rendu natif

Les quatre branches de référence conservent le même enchaînement général :

1. `course/view.php` charge le cours, vérifie l'accès avec les mécanismes de la plateforme et initialise le contexte de page ;
2. le format réel du cours est obtenu avec `course_get_format($course)` ;
3. le renderer propre au format est préchargé avec `$format->get_renderer($PAGE)` ;
4. le contenu est rendu par le format actif et les classes Output de `core_courseformat`.

Le cœur du rendu des sections repose sur `core_courseformat\\output\\section_renderer`, les classes Output de `core_courseformat\\output\\local\\content` et les templates Mustache `core_courseformat/local/content/*`. Le renderer de section sait résoudre les templates par classe Output ; les formats peuvent fournir leurs propres classes et méthodes de rendu. Le thème ne doit donc ni reconstruire les sections, ni générer lui-même la liste des activités, ni remplacer le renderer du format.

### 9.2 Comparaison des sources consultées

| Source | Moodle 4.5 | Moodle 5.3 | Iomad 4.5 | Iomad 5.2 |
|---|---|---|---|---|
| `course/view.php` | Présent à la racine | Sous `public/` | Présent à la racine | Sous `public/` |
| `course/format/classes/output/section_renderer.php` | Présent | Présent sous `public/` | Présent | Présent sous `public/` |
| `course/format/classes/output/local/content/section.php` | Présent | Présent sous `public/` | Présent | Présent sous `public/` |
| Templates `course/format/templates/local/content/*` | Présents | Présents sous `public/` | Présents | Présents sous `public/` |

Les structures de rendu et les fichiers principaux existent sur les quatre branches. La comparaison du template `local/content/section.mustache` montre notamment une différence entre 4.5 et 5.3 : Moodle 5.3 ajoute l'attribut conditionnel `data-returnoptions` sur le conteneur de section. Les données d'exemple du template ajoutent également `headinglevel` dans l'en-tête. Ces évolutions confirment qu'une copie locale de template doit être évitée tant qu'un besoin visuel précis ne l'impose pas.

Les arbres Moodle 5.3 et Iomad 5.2 contiennent aussi des classes Output supplémentaires, notamment autour de l'activité chooser, des activités restreintes et de la vue d'ensemble. Le rendu du cours continue donc d'évoluer ; une surcharge structurelle large augmenterait le risque de divergence.

### 9.3 Écarts Iomad à préserver

Dans `course/view.php`, Iomad ajoute un contrôle spécifique avant la récupération du cours :
- Iomad 4.5 appelle `iomad::iomad_check_course(...)` ;
- Iomad 5.2 importe `local_iomad\\iomad` et appelle `iomad::iomad_check_course(...)`.

Ce contrôle intervient avant le chargement du cours et ne doit pas être remplacé ou contourné par le thème. Les contrôles natifs `require_login($course)`, capacités, disponibilité des sections et vérifications de visibilité doivent rester intacts. Aucun appel direct aux tables Iomad ne sera introduit dans Project N.

### 9.4 Décision d'architecture P2.2

La première tranche de développement sera **une amélioration CSS mobile-first du DOM natif**, sans surcharge de `course/view.php`, sans renderer de cours Project N et sans copie des templates core.

Ordre de réalisation :
1. relever les sélecteurs et structures DOM réellement produits par les formats natifs sur les quatre environnements ;
2. inventorier les formats installés et vérifier les comportements topics, weekly, single activity et tout format additionnel présent dans les forks ;
3. définir les règles responsive sans masquer les actions, restrictions, états d'achèvement, badges, menus ou contrôles d'édition ;
4. ajouter des tests navigateur avec un véritable compte apprenant inscrit à un cours, et non le seul compte administrateur ;
5. auditer `/course/view.php?id=...` avec activités visibles, activité masquée, section restreinte, suivi d'achèvement et index du cours, aux largeurs 320, 390, 768 et 1280 CSS px.

Une surcharge du template wrapper `core_courseformat/local/content/section` ne sera envisagée que si un besoin non réalisable par CSS est démontré. Elle devra être limitée à ce wrapper, comparée aux quatre versions de référence, et conserver les blocs Mustache de surcharge ainsi que les attributs et données requis par le JavaScript Moodle.

### 9.5 Références des forks au moment de l'analyse

- Moodle 4.5 — `ericfalcon/moodle@c0690bbc765fccacd4956452cbff3f6aacad77c5` (`MOODLE_405_STABLE`).
- Moodle 5.3 — `ericfalcon/moodle@236a9d702e62dc11f5aa66e4c8b5239cfc26c3d8` (`MOODLE_503_STABLE`).
- Iomad 4.5 — `ericfalcon/iomad@114ac90f25f74d79e4aae7bd72a749d8ab41a50e` (`IOMAD_405_STABLE`).
- Iomad 5.2 — `ericfalcon/iomad@88a9a3e9997916a049048db536048918cbdc1e56` (`IOMAD_502_STABLE`).

Cette analyse est statique. Elle ne démontre pas encore le rendu effectif dans un navigateur, la compatibilité de tous les formats tiers, ni l'accessibilité de la page de cours. Ces points restent des critères de validation P2.2.


## 10. Navigation mobile et menu utilisateur — 13 novembre 2026

Une première barre de navigation basse est ajoutée à la navigation globale existante. Elle propose quatre destinations natives : accueil, formations, calendrier et profil. Les liens sont calculés côté serveur avec `moodle_url`; l'entrée courante est signalée par `aria-current="page"`. Le menu ne crée aucun contrôle d'accès : les pages natives restent responsables des autorisations.

Sur les écrans de moins de 768 CSS px, la barre est fixe en bas, avec cibles tactiles d'au moins 44 CSS px, prise en compte de `safe-area-inset-bottom` et espace réservé dans le document. Elle revient dans le flux normal sur tablette et ordinateur. Elle se masque lorsque le focus est placé dans un champ de formulaire afin de ne pas recouvrir le clavier virtuel ou la saisie. Le comportement doit encore être confirmé sur appareils réels et avec lecteurs d'écran.

Le menu utilisateur natif Boost est conservé : Project N ne surcharge ni `core/user_menu` ni `navbar.mustache`. Les templates Moodle 4.5 et 5.3 utilisent des attributs Bootstrap différents (`data-toggle` / `data-bs-toggle`) et chargent tous deux le module AMD `core/usermenu`. Le test Playwright vérifie désormais, sur les pages auditées et à chaque largeur 320/390/768/1280, que le clic ouvre réellement `#user-action-menu`. En cas d'échec, le rapport fournit le HTML du déclencheur et du menu pour identifier la cause avant tout correctif spécifique.

**État :** barre basse implémentée dans le code ; tests PHPUnit et navigateur ajoutés. La fonctionnalité n'est pas déclarée validée tant que les tests de la tête courante ne sont pas terminés sur Moodle 4.5/5.3 et Iomad 4.5/5.2. Le défaut signalé sur le menu utilisateur reste à reproduire dans la CI avant de choisir un correctif.


## 11. Réutilisation des correctifs d'accessibilité d'Épure — 13 novembre 2026

Le dépôt de référence est `ericfalcon/moodle-theme_epure`, branche `main`, version 1.17.0 au moment de l'examen. Son pré-audit `docs/Pré-audit-d’accessibilité.md` recense les défauts observés sur les pages Moodle et Iomad, les critères WCAG/RGAA concernés, les correctifs apportés et les limites qui restent du ressort du cœur ou des contenus pédagogiques.

Le module `amd/src/aria_repair.js` d'Épure est porté dans Project N sous le nom `theme_projectn/aria_repair`, avec son fichier AMD compilé. Il traite les défauts de sémantique suivants, sans remplacer les composants ni leurs interactions natives :
- normalisation de `aria-hidden="1"` en valeur ARIA booléenne valide ;
- nettoyage des références inexistantes dans `aria-controls` ;
- nommage distinct des navigations `.moremenu` du site et de la page ;
- retrait du parcours clavier du bouton « Effacer mon choix » tant qu'il est masqué ;
- masquage aux technologies d'assistance du texte indicatif « Aucune sélection » dans une listebox d'autocomplétion vide ;
- rôle `separator` et valeur `aria-valuenow` pour la poignée de redimensionnement TinyMCE qui en est dépourvue.

Le renderer Project N charge le module via `full_header()`. Les chaînes « Menu du site » et « Menu de la page » sont disponibles en français et en anglais. L'audit Playwright contrôle les noms des navigations, les valeurs `aria-hidden` et les références `aria-controls` sur les pages et les quatre largeurs testées.

**Limite importante :** ce module ne répare pas le fonctionnement du menu utilisateur. Épure ne surcharge pas non plus le template natif `core/user_menu` ni le menu Boost pour en corriger l'ouverture ; il conserve l'initialisation native. Le défaut d'ouverture observé dans les tests Project N doit donc être diagnostiqué séparément, à partir des versions exactes de Bootstrap, des attributs de déclenchement et de l'initialisation AMD. Aucun correctif de menu ne doit être déduit du seul portage ARIA.

Références :
- Épure : `amd/src/aria_repair.js`, commit `89f89631de34abf862127f58af276ca90c75bf38` ;
- Épure : `docs/Pré-audit-d’accessibilité.md` ;
- Project N : `amd/src/aria_repair.js`, `amd/build/aria_repair.min.js`, `classes/output/core_renderer.php`.

Les résultats de la CI sur la tête courante restent requis avant de considérer ce portage comme validé sur les quatre plateformes.


## 12. Diagnostic du menu utilisateur et correction — 13 novembre 2026

Le run CI `43421421311` a terminé en échec sur les quatre environnements de référence. PHPUnit réussit sur les quatre ; l'étape navigateur échoue avant la production des rapports axe-core, car le menu utilisateur natif ne s'ouvre pas.

La cause est l'override local `templates/core/user_menu.mustache` : il imposait `data-bs-toggle` et l'API statique `Dropdown.getOrCreateInstance()` de Bootstrap 5 à tous les environnements. Moodle/Iomad 4.5 utilisent Bootstrap 4.6.2, dont le déclencheur est `data-toggle="dropdown"` et dont le module AMD ne fournit pas `getOrCreateInstance()`. L'initialisation personnalisée empêchait donc l'ouverture du menu. En outre, le template natif de chaque version porte déjà les attributs Bootstrap adaptés à sa génération.

**Correction appliquée :** suppression de l'override `templates/core/user_menu.mustache`. Project N revient au template natif Moodle/Boost de la version installée, qui conserve l'identifiant `user-menu-toggle`, les attributs Bootstrap corrects et l'initialisation `core/usermenu`. Le thème ne duplique plus l'initialisation du dropdown.

Commit : `84d864bd7eddf69fee4c64db2011b25752dc4f85` — `Restore native Moodle user menu across Bootstrap generations`.

**Validation attendue :** nouvelle exécution CI sur les quatre environnements ; vérifier l'ouverture et la fermeture du menu, l'état `aria-expanded`, les sous-menus, puis obtenir les rapports axe-core. Cette correction statique n'est pas encore considérée comme validée tant que ces jobs ne sont pas terminés.

## 7. Correctif du menu utilisateur — 14 novembre 2026

L'audit axe-core du commit `fed645c` a identifié `label-content-name-mismatch` sur `#user-menu-toggle`, sur les cinq parcours et les quatre largeurs. Le nom accessible générique « User menu » ne reprenait pas le texte visible du bouton (initiales ou nom du compte).

Correctifs appliqués sur `feature/p2-learner-workspace` :
- `amd/src/aria_repair.js` inclut désormais le texte visible de `.userbutton` dans le `aria-label` existant du déclencheur, sans remplacer le libellé traduit ;
- `amd/build/aria_repair.min.js` est synchronisé avec le module source ;
- la double initialisation du module depuis `core_renderer::full_header()` et le hook de sortie a été supprimée ; le hook reste le point d'entrée unique ;
- le test Playwright vérifie que le nom accessible contient le texte visible et attend la réparation avant l'assertion ;
- la version de développement est passée à `2026111400`.

**État de validation : non confirmé.** Le run antérieur `43424584187` exécutait bien PHPUnit sur les quatre plateformes, mais axe-core échouait sur le défaut du menu. Les runs déclenchés après le correctif (`43639565637`, `43639724706` et leurs contrôles qualité) se sont terminés avant la première étape de chaque job : aucun log d'exécution ou résultat PHPUnit/axe-core n'est disponible. Le correctif est donc présent dans la branche, mais il ne doit pas être déclaré validé tant qu'une exécution réelle de la matrice n'a pas terminé.

## 8. Formats de cours natifs — comparaison Moodle 4.5 / 5.3

Inspection des forks `ericfalcon/moodle`, branches `MOODLE_405_STABLE` et `MOODLE_503_STABLE`, le 14 novembre 2026.

### 8.1 Formats à sections

Le premier style P2.2 cible les structures natives `.course-section`, `.section-item` et `.activity-item`, sans remplacer les templates de format. Les listes `topics`, `weeks` et `ctopics` sont neutralisées visuellement uniquement pour éviter la double présentation des puces ; leur ordre DOM et les contrôles natifs sont conservés.

Les tests doivent vérifier au minimum :
- format thématique (`topics`) ;
- format hebdomadaire (`weeks`) ;
- sections masquées et activités masquées ;
- sections restreintes par disponibilité, pour un apprenant qui ne remplit pas les conditions puis pour un apprenant qui les remplit ;
- édition activée, afin de vérifier les menus d'action et le sélecteur d'activité.

Le CSS ne doit jamais rendre visibles des éléments que Moodle ne rend pas visibles au profil courant, ni neutraliser les états d'indisponibilité.

### 8.2 Format activité unique

Le format natif `singleactivity` ne doit pas être traité comme un format à sections ordinaire :
- sur Moodle 4.5, `format_singleactivity` expose son activité par sa logique interne `get_activity()` et ne possède pas de page de cours classique (`has_view_page() === false`) ;
- sur Moodle 5.3, la classe implémente en plus `core_courseformat\main_activity_interface` et expose `get_main_activity(): ?\cm_info`. Elle indique également `uses_sections() === false` et `get_sectionnum() === 0`.

Conséquence pour Project N : ne pas ajouter de renderer ou de template spécifique au thème pour ce format. Le format et Moodle doivent conserver la responsabilité de l'activité principale, de la redirection et de ses contrôles d'accès. Les styles `.path-course-view .course-content .course-section` ne doivent pas imposer de structure ni masquer le contenu de l'activité principale.

Test d'intégration à ajouter : créer un cours `singleactivity` configuré avec une activité principale de type Page, l'inscrire à un apprenant, puis vérifier que `/course/view.php?id=…` aboutit au parcours natif attendu sur Moodle 4.5 et 5.3. Contrôler aussi le comportement lorsque l'activité principale est absente ou inaccessible. Ne pas fabriquer artificiellement une page de cours si Moodle redirige vers l'activité.

### 8.3 Différence d'API à ne pas masquer

Le contrat `core_courseformat\main_activity_interface` est présent dans la classe du format activité unique Moodle 5.3 mais pas dans la version 4.5 examinée. Toute détection de l'activité principale dans le thème doit donc passer par les API de format disponibles dans la version installée, et non appeler directement cette interface sur Moodle 4.5.

### 8.4 État

- [x] Comparaison statique des implémentations `singleactivity` Moodle 4.5 et 5.3.
- [x] Décision de conserver le renderer et la navigation natifs.
- [x] Retirer `singleactivity` du parcours CI de référence : ce format particulier n'est pas représentatif d'un cours standard et ne fait plus partie de P2.2.
- [ ] Ajouter les scénarios d'apprenant avec et sans disponibilité de section.
- [ ] Vérifier les formats supplémentaires éventuellement utilisés par les clients Iomad, sans les supposer présents dans Moodle standard.


## 12. Validation du parcours apprenant réel — 15 novembre 2026

La préparation CI crée désormais deux cours réellement inscrits au compte apprenant dédié :
- un cours au format natif thématique (`topics`), contenant une activité Page visible et une activité Page masquée ;
- un cours au format natif hebdomadaire (`weeks`), contenant une activité Page visible.

Le nouveau script `tests/ci/learner-course-check.cjs` vérifie, avec une session Playwright distincte de celle de l'administrateur :
- la connexion du compte apprenant non privilégié ;
- l'accès effectif aux deux pages de cours, sans redirection vers la connexion ;
- la présence du conteneur natif `.course-content` ;
- la présence de l'activité visible attendue ;
- l'absence de l'activité masquée dans le DOM présenté à l'apprenant ;
- l'absence de débordement horizontal global aux largeurs 320, 390, 768 et 1280 CSS px.

Le workflow `.github/workflows/platform-test-reusable.yml` exécute ce contrôle après le démarrage du serveur web et avant l'audit axe-core. Les identifiants et identifiants de cours sont transmis entre étapes via `GITHUB_ENV`, sans les exposer dans les journaux.

**Limites restantes P2.2 :**
- le format activité unique (`singleactivity`) n'est pas encore créé ni parcouru dans la CI ;
- les sections soumises à restriction de disponibilité ne sont pas encore couvertes par un scénario apprenant avec/sans condition remplie ;
- les formats additionnels des forks clients doivent être inventoriés et testés séparément ;
- les parcours d'édition formateur ne font pas partie de cette validation apprenant.

**État :** le script et le workflow sont enregistrés sur `feature/p2-learner-workspace`. Ils ne sont pas déclarés validés avant la réussite d'une nouvelle exécution CI sur les quatre environnements de référence.


## 13. Extension des fixtures apprenant — 15 novembre 2026

La préparation CI est étendue pour créer, sur les installations Moodle/Iomad de référence :
- deux sections de cours avec restriction de disponibilité par date, l'une dont la condition n'est pas remplie et l'autre dont la condition est remplie ;
- un cours natif `singleactivity` configuré pour une activité Page principale, inscrit au même compte apprenant.

Le scénario Playwright vérifie que la section et l'activité indisponibles ne sont pas exposées, que la section et l'activité devenues disponibles sont visibles, et que l'accès au cours `singleactivity` redirige vers l'activité Page native attendue. Le contrôle responsive est également rejoué aux largeurs 320, 390, 768 et 1280 CSS px.

La fixture réutilise le modèle de ressource Page même lorsque le cours existe déjà, afin de permettre des réexécutions CI idempotentes. Les restrictions sont enregistrées dans le champ natif `availability` avec une condition `availability_date` ; aucune logique d'accès parallèle n'est ajoutée au thème.

**État :** code ajouté sur `feature/p2-learner-workspace`. Le résultat fonctionnel n'est pas validé avant exécution complète des jobs Moodle 4.5/5.3 et Iomad 4.5/5.2. Le scénario n'a pas encore été exécuté en environnement réel dans cette session.


## 14. Résultat CI après ajout des scénarios — 15 novembre 2026

La tête `7ad63f21ab690410da3a1de49fedf3c373111530` a déclenché les runs qualité `43748266551` et plateformes `43748266547`. Les trois jobs PHP (8.1/8.2/8.3) et les quatre environnements de référence (Moodle 4.5/5.3, Iomad 4.5/5.2) sont en échec. Les journaux renvoient `BlobNotFound` et les étapes détaillées ne sont pas accessibles via l’API disponible. Aucun diagnostic fiable de la cause ne peut être posé.

Le contrôle syntaxe PHP conserve désormais un journal `php-syntax.log` en artefact même en cas d'échec ; aucun artefact n'est remonté pour ce run. Les scénarios `singleactivity` et disponibilité sont donc codés mais non validés. Ne pas fusionner tant que des journaux exploitables et une matrice verte ne sont pas obtenus.


### 7.2 Résolution du chargement natif et validation de la matrice — 26 décembre 2026

Le run 52005812828 valide la tête da6f62ae381edc501fc1ecc9b28467da6f3f9817 sur Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2. Les quatre environnements passent les tests d'accès apprenant, les contrôles responsive et l'audit axe-core ; le contrôle qualité passe également sur PHP 8.1, 8.2 et 8.3.

Les diagnostics ont permis de distinguer trois problèmes de test/intégration :
- le titre de la section disponible apparaît à la fois dans le contenu du cours et dans le plan de section ; le test Playwright cible désormais .course-content afin de ne pas confondre cette duplication normale avec une section absente ;
- requirejs.defined() ne garantit pas que le module AMD a exécuté sa fabrique ; le test attend désormais explicitement l'exécution de theme_boost/loader et core/usermenu avant de tester le menu natif ;
- sur Moodle 5.3, le libellé visible du prénom sur grand écran n'était pas inclus dans le nom accessible du menu utilisateur ; aria_repair reprend désormais les initiales et le prénom visibles, et le fichier compilé amd/build/aria_repair.min.js est aligné sur la source.

Le contrôle axe-core signale zéro violation imputable à Project N sur les états audités. Les anomalies natives Moodle/Iomad restent distinguées et ne sont pas déclarées corrigées. La PR #4 reste en brouillon : la validation automatisée de cette tranche est réussie, mais les formats additionnels des forks clients et les tests manuels clavier, lecteur d'écran, zoom et reflow restent à effectuer avant clôture complète de P2.2. P2.3 conserve la cloche, les notifications, leurs compteurs, leurs préférences et leurs pages de consultation natifs Moodle/Boost : Project N ne crée aucun compteur ni liste parallèle. Pour l'accessibilité, `aria_repair` reprend d'Épure la création de la région live dès l'initialisation du module, puis l'annonce des nouveaux toasts natifs Boost dans cette région `role="status"` / `aria-live="polite" `. Un scénario Playwright injecte un toast de contrôle et vérifie l'annonce ; la validation de la matrice sur les quatre plateformes reste à confirmer.


## 15. P2.4 — action suivante dans les états vides — 28 décembre 2026

L'analyse des templates du tableau de bord a montré que le lien « Voir tous les cours » était déjà présent, mais uniquement dans l'en-tête du bloc. Lorsqu'aucun cours n'est affiché, l'action suivante se trouvait donc à distance du message expliquant l'absence de contenu.

La première correction P2.4 :
- place le lien natif vers `/my/courses.php` directement sous l'explication de l'état vide apprenant ;
- conserve la vue formateur uniquement lorsqu'au moins un cours enseigné est présent ; aucun état vide formateur n'est rendu ;
- conserve le lien d'en-tête lorsque la liste contient des cours ;
- évite de répéter le même lien dans l'en-tête et dans l'état vide ;
- réutilise le libellé déjà traduit, sans modifier la terminologie existante ;
- conserve Moodle responsable des inscriptions, des droits et de l'accès à la page cible.

Un test PHPUnit vérifie le placement DOM de l'action dans le seul état vide réellement accessible (apprenant). Un test distinct vérifie que la vue formateur n'est rendue que lorsqu'un cours enseigné existe. Le style réutilise les dimensions tactiles déjà prévues pour les liens d'action.

**État :** implémentation et test ajoutés sur la branche `feature/p2.4-empty-state-actions`. La correction n'est pas déclarée validée avant exécution de PHPUnit, compilation SCSS, Playwright et axe-core sur Moodle 4.5/5.3 et Iomad 4.5/5.2.


## 16. P2.4 — contrat DOM des actions d’état vide — 28 décembre 2026

La PR #11 est fusionnée dans `main` (commit `083fa699d0c4780021447e68afa7d1277a255162`). La première action suivante est donc intégrée dans les états vides apprenant et formateur.

La revue du test PHPUnit associé a révélé une lacune : les assertions précédentes vérifiaient la présence du lien et de son URL dans le HTML, mais pas son emplacement réel. Elles pouvaient réussir même si le lien était déplacé hors de l’état vide ou placé avant l’explication.

La tranche suivante renforce le contrat de rendu avec une analyse DOM :
- exactement un conteneur d’état vide par vue ;
- exactement une action dans ce conteneur ;
- destination native et libellé attendus ;
- action située après le paragraphe explicatif ;
- absence de doublon dans l’en-tête.

Aucune modification fonctionnelle ou chaîne de langue n’est nécessaire. Cette amélioration sécurise la régression de la PR #11 avant de poursuivre les états d’indisponibilité et les erreurs, qui devront faire l’objet d’un défaut concret et d’un test dédié.


## 17. Corrections après revue fonctionnelle — 28 décembre 2026

La revue a identifié trois défauts à corriger :

- **Navigation desktop :** le hook `before_standard_top_of_body_html_generation` injectait la navigation avant le rendu du layout Boost, donc avant sa barre fixe. Le hook est désormais réservé aux réparations ARIA ; la navigation est rendue par `core_renderer::full_header()`, après le header Boost. Le test Playwright vérifie son positionnement sous la barre fixe à 768 et 1280 CSS px.
- **Notifications :** Boost fournit déjà le conteneur natif `.toast-wrapper` avec `aria-live="polite"`. Le relais `statusRegion` / `announce` / `statusMessages` de Project N, sa région parallèle et son test qui fabriquait un nouveau wrapper sont supprimés. Playwright vérifie le conteneur natif réel et l'absence de région redondante.
- **Vue formateur :** `core_renderer::full_header()` ne rend cette vue que si `hasteachercourses` est vrai. L'état vide formateur était donc inatteignable ; son markup, ses chaînes et ses données sont retirés. Les tests couvrent l'état vide apprenant et la vue formateur avec un cours réellement enseigné.

Les libellés et la documentation utilisent désormais exclusivement le nom « Project N ».


## 14. Extension de l'audit d'accessibilité au format singleactivity — 28 décembre 2026

Le scénario Playwright de P2.2 vérifiait déjà que l'URL native du cours au format `singleactivity` redirige l'apprenant vers l'activité Page configurée et que le contenu reste sans débordement horizontal aux largeurs de référence. L'audit axe-core ne couvrait toutefois pas encore cette page d'activité.

**Complément apporté :**
- ajout du parcours `learner-singleactivity-view` dans `tests/ci/axe-audit.cjs`, à partir du cours réel préparé par `tests/ci/prepare-learner.php` ;
- vérification que `/course/view.php?id=…` aboutit bien à `/mod/page/view.php` ;
- vérification de la présence du contenu natif attendu avant l'audit ;
- exécution de l'audit axe-core et des contrôles de navigation aux quatre largeurs déjà utilisées : 320, 390, 768 et 1280 CSS px.

Aucun renderer, template ou contrôle d'accès Moodle n'est remplacé. Le format `singleactivity` et le module Page restent entièrement responsables de leur rendu et de leur navigation.

**Statut :** code de test ajouté ; validation multi-plateforme en attente du résultat CI sur la branche de travail. Cette extension ne vaut pas validation manuelle avec clavier, lecteur d'écran ou appareil réel.


## 18. Priorité aux pages d’activités des cours standards — 28 décembre 2026

Le format `singleactivity` n'est pas représentatif du parcours ordinaire : il redirige l'apprenant vers une activité unique et ne permet pas d'évaluer la navigation entre sections et activités d'un cours courant. Il ne constitue donc plus un axe prioritaire de P2.2.

La validation porte désormais sur l'ouverture des modules depuis un cours standard, puis sur leur page de consultation/utilisation native. Le scénario Playwright ouvre le cours apprenant `topics`, repère le lien de la ressource Page visible dans `.course-content`, suit ce lien natif vers `/mod/page/view.php?id=…`, vérifie le contenu attendu, puis applique axe-core et les contrôles responsive à 320, 390, 768 et 1280 CSS px.

Cette première étape vérifie le gabarit de consultation d'un module, son en-tête, ses repères de navigation et son contenu. Elle ne suffit pas à valider les interactions propres aux activités évaluatives ou collaboratives. Les scénarios suivants devront couvrir au minimum un Devoir, un Forum et un Test, en s'appuyant sur les fixtures natives et en comparant Boost et Project N. Les comportements propres à chaque module doivent rester sous la responsabilité de Moodle/Iomad ; le thème ne doit agir que sur la présentation et les adaptations accessibles dont la nécessité est démontrée.


## 19. Défaut de landmark hérité du layout Boost — 28 décembre 2026

La première exécution de la nouvelle page d'activité a révélé une violation axe-core `region` sur le titre natif `#region-main > h2` (et sur `.activity-header` sous Moodle 4.5). Le constat apparaît sur Moodle 4.5, Moodle 5.3 et Iomad 5.2. Le template natif Boost `columns2.mustache` expose `#region-main` comme un `div` sans rôle de landmark ni nom accessible ; Project N hérite de cette structure et ne remplace pas le layout.

Le contrôle est donc classé explicitement comme dette d'accessibilité du socle Moodle/Iomad dans le rapport `platformCoreExclusions`, avec des sélecteurs strictement limités au titre et à l'en-tête natifs de l'activité. Il ne s'agit pas de supprimer l'anomalie du rapport : elle reste visible séparément des violations imputables au thème. Aucun rôle `main` n'est ajouté par Project N sans analyse du contrat de tous les layouts et du risque de landmark principal en doublon.

**État :** Iomad 4.5 reste à confirmer dans la première matrice. La correction de classification doit être revalidée par une nouvelle CI complète. Une correction éventuelle du layout doit être traitée en amont dans Moodle/Iomad ou faire l'objet d'une adaptation de thème démontrée sûre sur tous les layouts concernés.


## 20. Nettoyage des fixtures de test après réorientation — 28 décembre 2026

La réorientation ne doit pas se limiter à l'audit axe-core. Le contrôle Playwright séparé `learner-course-check.cjs` et la préparation `prepare-learner.php` conservaient encore un cours `singleactivity` ainsi que la variable `LEARNER_SINGLEACTIVITY_COURSE_ID`. Ces éléments étaient devenus inutilisés par l'audit recentré sur les cours standards.

La fixture du cours activité unique, son inscription et sa ressource Page ont été retirées de `prepare-learner.php`. Le contrôle dédié et sa variable d'environnement ont été retirés de `learner-course-check.cjs`. Les contrôles apprenant portent désormais sur les cours natifs `topics` et `weeks`, les activités visibles/masquées, les restrictions de disponibilité et l'ouverture d'une ressource Page depuis le cours standard `topics`.

Les mentions historiques de `singleactivity` dans les sections antérieures décrivent les travaux réalisés à cette date ; elles ne décrivent plus la suite de tests exécutée par la branche actuelle.


## 21. Audit des modules Devoir, Forum et Test — 28 décembre 2026

La première couverture de P2.2 portait sur la ressource Page. Cette tranche étend le parcours apprenant aux trois familles de modules demandées, sans modifier leur rendu ni leurs interactions natives :

- **Devoir** : page native `/mod/assign/view.php`, avec les paramètres par défaut du générateur de test natif du module ;
- **Forum** : page native `/mod/forum/view.php`, avec les paramètres par défaut du générateur de test natif du module ;
- **Test** : page native `/mod/quiz/view.php`, avec les paramètres par défaut du générateur de test natif du module, sans question ni tentative préconfigurée.

Les trois instances sont créées dans le cours apprenant standard `topics` par `testing_data_generator::create_module()`. Les générateurs spécifiques à chaque module fournissent les paramètres requis par la version Moodle/Iomad exécutée. Les identifiants de modules sont transmis au navigateur via `GITHUB_ENV`. L'audit Playwright ouvre chacune des pages natives, puis exécute axe-core et les contrôles responsive à 320, 390, 768 et 1280 CSS px, comme pour la ressource Page.

Cette tranche vérifie les pages de consultation et leurs gabarits, pas encore les parcours complets de dépôt, de publication d'une discussion ou de tentative de test. Ces interactions nécessitent des scénarios dédiés, avec données et états métier contrôlés. Les règles d'accès, capacités, disponibilité, tentatives et soumissions restent celles de Moodle/Iomad.

**État au moment de l'ouverture de la PR :** fixtures et parcours d'audit ajoutés ; aucune validation runtime n'est revendiquée. Les tests PHP, l'installation des modules et l'audit navigateur doivent être confirmés sur Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2.

## 21. Fixtures natives Devoir, Forum et Test — 29 décembre 2026

La première CI de la PR #15 a validé PHPUnit, mais les quatre environnements ont échoué pendant la préparation des données navigateur, avant Playwright et axe-core. Le script `tests/ci/prepare-learner.php` construisait des objets `add_moduleinfo()` très détaillés, avec de nombreux paramètres propres aux modules. Cette duplication est fragile entre versions Moodle/Iomad et n'est pas la méthode retenue dans Épure.

La référence Épure `tests/behat/preaudit.feature` prépare les activités avec les fixtures natives Behat, en ne fournissant que les champs nécessaires (type, cours, nom, identifiant et achèvement), puis laisse Moodle appliquer les valeurs par défaut de chaque module. Project N réduit donc les fixtures Devoir, Forum et Test aux seuls champs d'identification et conserve la création par l'API native Moodle. Les réglages propres aux modules ne sont ajoutés que lorsqu'un scénario de test en dépend réellement.

La correction supprime notamment les longues listes de paramètres copiées dans le script, dont certaines différences de nommage entre formulaires et stockage peuvent provoquer des écritures invalides. La cause SQL exacte de l'échec initial n'est pas établie par le log disponible ; la correction vise le défaut de méthode identifié par comparaison avec Épure, sans prétendre avoir isolé un champ fautif unique.

**Validation attendue :** relancer la préparation des fixtures sur Moodle 4.5/5.3 et Iomad 4.5/5.2, puis vérifier les trois URL natives, les titres attendus, axe-core et les largeurs 320/390/768/1280. Les tests de dépôt de devoir, de discussion et de tentative de Test restent hors périmètre de cette tranche.


### Correction de la fixture Forum (29 décembre 2026)

La première CI utilisant les générateurs natifs a confirmé la préparation des activités sur les quatre plateformes et exécuté Playwright. Elle a révélé que le repérage idempotent d'une activité réutilisait le premier module du type demandé dans le cours. Moodle peut créer automatiquement un forum d'annonces ; l'identifiant transmis au navigateur désignait donc ce forum par défaut et non l'activité « Learner forum validation ». Le repérage est désormais effectué par le nom exact de l'instance, puis par son couple module/instance dans `course_modules`. Cette correction évite de confondre une activité native préexistante avec la fixture de validation.


### Correction de l'audit ARIA et extension du classement des landmarks — 29 décembre 2026

La CI du commit `f8b3f6080cd494ef23e8899c2aaf1afb5c85efb1` a confirmé deux causes distinctes :

- **Moodle 5.3 :** le contrôle natif `#jump-to-activity` porte directement la classe `urlselect` sur l'élément `select`. Le sélecteur repris d'Épure (`.urlselect select`) ne couvre que le cas où `select` est un descendant d'un conteneur `.urlselect`. Le correctif Project N couvre maintenant les deux structures (`.urlselect select` et `select.urlselect`). Le test attend aussi l'ajout effectif de `aria-describedby` lorsque ce contrôle existe, afin de ne pas confondre chargement AMD et défaut de réparation.
- **Moodle/Iomad 4.5 et Iomad 5.2 :** la règle axe `region` apparaît sur les pages natives Devoir, Forum et Test, aux quatre largeurs, pour les seuls sélecteurs `#region-main > h2` et `.activity-header`. Le classement `platformCoreExclusions` est étendu à ces trois pages, en plus de la ressource Page. Les occurrences restent enregistrées dans le rapport et ne sont pas présentées comme corrigées.

La même correction du sélecteur est appliquée à la source AMD et à son build distribué. Le défaut de landmark Boost reste une dette d'accessibilité du socle : il devra être signalé en amont dans Moodle Tracker après confirmation sur les versions et layouts concernés. L'exclusion de CI ne remplace pas ce signalement et ne masque aucun autre nœud de la règle `region`.

**Validation attendue :** nouvelle CI complète sur Moodle 4.5/5.3 et Iomad 4.5/5.2. Vérifier notamment que le contrôle `#jump-to-activity` reçoit bien `projectn-note-changes` sur Moodle 5.3 et que les seules occurrences natives identifiées sont classées séparément.


## 29 décembre 2026 — stabilisation des infobulles pendant l'audit axe-core

Le run `52508949260` sur le SHA `75d2052b2ce313dfacaba4c19bbadebf1ab113fb` a terminé les contrôles de préparation, PHPUnit et les parcours Playwright. Moodle 4.5, Iomad 4.5 et Iomad 5.2 ont terminé avec succès ; Moodle 5.3 a échoué dans `auditPage()` avant l'appel à axe-core. La trace désigne l'attente de disparition de `.tooltip` (et non l'assertion ARIA du sélecteur `urlselect`).

Le test ne doit pas exiger la destruction immédiate du nœud DOM Bootstrap : les versions Bootstrap 4 et 5 peuvent conserver un tooltip masqué après `hide()`. La correction ferme explicitement les instances initialisées (API Bootstrap 5 ou plugin jQuery Bootstrap 4), attend la fin des animations puis vérifie que les infobulles ne sont plus visibles. Les nœuds transitoires masqués sont ensuite retirés du seul contexte navigateur isolé de l'audit. Les contrôles ARIA et les règles axe-core restent inchangés.

**Validation attendue :** nouvelle matrice sur les quatre plateformes. Vérifier que Moodle 5.3 atteint les audits axe-core Devoir, Forum et Test, puis examiner toutes les violations et exclusions enregistrées. Cette correction de test ne constitue pas encore une validation de l'accessibilité des pages.

## 22. Premiers parcours Behat par rôle — 30 décembre 2026

Project N dispose désormais de scénarios Behat fonctionnels couvrant les deux parcours de base :
- **Apprenant :** accès au tableau de bord `/my/`, repérage du cours inscrit et ouverture de sa page.
- **Formateur :** accès au tableau de bord, repérage du cours enseigné et ouverture de sa page.

Les scénarios utilisent les contextes Moodle natifs. Un contexte de test Project N ajoute uniquement le rattachement des utilisateurs à une entreprise de test lorsque Iomad est détecté ; il est sans effet sur Moodle. Les tests ne modifient ni les règles métier ni les données d'une instance réelle.

La CI exécute Behat avec Selenium Chrome et Moodle Plugin CI sur Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2. Le run `52642685488` a validé **2 scénarios et 22 étapes sur chacune des quatre plateformes**. Les contrôles d'intégration et d'accessibilité de la même matrice ont également terminé avec succès.

## 23. Interactions natives Devoir, Forum et Test — 29 décembre 2026

Après la validation des pages de consultation dans la PR #15, P2.2 étend les scénarios au-delà du simple affichage. Les tests utilisent le compte apprenant inscrit au cours standard `topics` et interagissent avec les formulaires et contrôles natifs des modules.

- **Devoir :** ouvrir l'activité, accéder à l'action native de dépôt, saisir un texte dans l'éditeur Moodle et enregistrer la soumission. La fixture active le plugin de remise de texte en ligne et désactive l'étape de brouillon afin que l'enregistrement produise une soumission effective.
- **Forum :** ouvrir une discussion préparée par les fixtures natives, répondre avec l'éditeur Moodle, publier le message et vérifier sa présence dans le fil. Le scénario porte sur une réponse, pas sur la création d'un sujet.
- **Test :** préparer une vraie question à choix multiple dans la banque de questions du cours, l'ajouter au test avec `quiz_add_quiz_question()`, démarrer une tentative apprenant, sélectionner une réponse puis terminer et envoyer la tentative.

Les fixtures utilisent les générateurs de modules et de questions Moodle. Les contrôles d'accès, capacités, états de soumission, règles de tentative et traitements des réponses restent exécutés par Moodle/Iomad ; aucun appel direct aux tables métier n'est utilisé pour simuler une soumission ou une réponse. Les seuls ajustements directs de données concernent les paramètres de fixture du devoir et du test, nécessaires à la reproductibilité du parcours.

Le script `tests/ci/learner-activity-interactions.cjs` est appelé dans la matrice navigateur des quatre plateformes de référence. Il contrôle également l'absence de débordement horizontal sur les pages initiales aux largeurs 320, 390, 768 et 1280 CSS px, puis réalise chaque interaction à 390 CSS px.

**Fichiers concernés :** `tests/ci/prepare-learner.php`, `tests/ci/learner-activity-interactions.cjs`, `.github/workflows/platform-test-reusable.yml` et ce document.

**État au 29 décembre 2026 :** code ajouté sur la branche `test/p2.2-native-activity-interactions` et proposé dans la [PR #16](https://github.com/ericfalcon/moodle-theme-project-n/pull/16), actuellement en brouillon. Aucune validation runtime n'est revendiquée à ce stade. La CI doit confirmer les générateurs de questions, les formulaires d'édition TinyMCE/Atto, la soumission Devoir, la réponse Forum et la tentative Test sur Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2. Les tests manuels clavier, lecteur d'écran et appareils réels restent nécessaires.

**Correctifs après le premier diagnostic CI — 30 décembre 2026 :** le script de préparation charge explicitement l'autoloader Composer avant les générateurs de test afin que les classes PHPUnit référencées par les générateurs versionnés soient disponibles en exécution CLI. Le contrôle responsive conserve le seuil strict, ignore uniquement les tiroirs Boost fermés ou entièrement hors de l'écran ; un tiroir ouvert et visible reste contrôlé et remonte les éléments DOM responsables des débordements. Le fil d'Ariane natif a été corrigé pour annuler ses marges horizontales excessives sur les écrans étroits et autoriser le retour à la ligne. Ces ajustements attendent une nouvelle exécution réelle sur les quatre plateformes.
